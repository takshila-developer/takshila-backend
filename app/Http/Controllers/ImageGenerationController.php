<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Tag;
use App\Models\ApiUsage;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Services\S3StorageService;
use App\Models\Setting;
use App\Models\AiModel;
use App\Models\Provider;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Services\Ai\ImageGeneration\ImageGeneratorFactory;
use App\Services\Ai\ProviderError;
use App\Services\Ai\ProviderGate;
use App\Services\Ai\RetryPolicy;
use App\Services\ProductTaggingService;
use App\Services\Design\Studio\TrustedImageUrl;
use App\Support\UnverifiedDesignLimit;


class ImageGenerationController extends Controller
{
    /**
     * Distinct stylistic directions appended per-variant during a divergent batch (Stage 4),
     * so the 3 candidates diverge instead of collapsing into near-identical restyles of the
     * same seed (mitigates GenAI design fixation / output homogenization).
     */
    private const VARIANT_STYLE_HINTS = [
        'Render this as a clean, minimalist interpretation with refined, understated lines.',
        'Render this as a bold, statement-making interpretation with more dramatic, elevated proportions.',
        'Render this as an intricate, detail-rich interpretation with ornate, romantic embellishment.',
    ];

    /**
     * Remove secrets and large blobs from API usage payloads.
     *
     * @param array<string,mixed>|null $data
     * @return array<string,mixed>|null
     */
    private function sanitizeApiUsageJson(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $maxStringLen = 2000; // keep payloads readable but bounded
        $maxDepth = 8;

        $sanitize = function ($value, int $depth) use (&$sanitize, $maxStringLen, $maxDepth) {
            if ($depth > $maxDepth) {
                return '[truncated: depth]';
            }

            if (is_string($value)) {
                // strip obvious API key query param patterns
                $value = preg_replace('/([?&]key=)[^&]+/i', '$1[redacted]', $value) ?? $value;

                if (mb_strlen($value) > $maxStringLen) {
                    return mb_substr($value, 0, $maxStringLen) . '… [truncated]';
                }
                return $value;
            }

            if (is_array($value)) {
                // remove huge base64/binary carriers commonly used by Gemini responses
                foreach (['inlineData', 'inline_data'] as $k) {
                    if (array_key_exists($k, $value)) {
                        $value[$k] = '[stripped:inlineData]';
                    }
                }
                if (array_key_exists('data', $value) && is_string($value['data']) && mb_strlen($value['data']) > 200) {
                    $value['data'] = '[stripped:data]';
                }

                $out = [];
                $i = 0;
                foreach ($value as $k => $v) {
                    $i++;
                    if ($i > 200) {
                        $out['[truncated]'] = 'too many items';
                        break;
                    }
                    $out[$k] = $sanitize($v, $depth + 1);
                }
                return $out;
            }

            if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
                return $value;
            }

            return (string) $value;
        };

        /** @var array<string,mixed> $data */
        $clean = $sanitize($data, 0);
        return is_array($clean) ? $clean : null;
    }
    private function buildAutoTagsFromAttributes(array $metaData): array
    {
        $tags = [];

        $metalType = strtolower((string)($metaData['metalType'] ?? ''));
        if ($metalType === 'gold') {
            $tags[] = ['name' => 'Gold', 'category' => 'Metal'];
            $goldType = strtolower((string)($metaData['goldType'] ?? ''));
            if (in_array($goldType, ['rose', 'yellow', 'white'], true)) {
                $tags[] = ['name' => ucfirst($goldType) . ' Gold', 'category' => 'Gold Type'];
            }
        }

        if ($metalType === 'silver') {
            $tags[] = ['name' => 'Silver', 'category' => 'Metal'];
            $plating = strtolower((string) ($metaData['goldPlating'] ?? 'none'));
            if (in_array($plating, ['yellow', 'white', 'rose'], true)) {
                $tags[] = [
                    'name' => ucfirst($plating) . ' Gold Plating',
                    'category' => 'Gold Plating',
                ];
            }
        }

        if ($metalType === 'platinum') {
            $tags[] = ['name' => 'Platinum', 'category' => 'Metal'];
        }

        $stoneType = strtolower((string)($metaData['stoneType'] ?? ''));
        if (in_array($stoneType, ['diamond', 'moissanite', 'sapphire'], true)) {
            $tags[] = ['name' => ucfirst($stoneType), 'category' => 'Stone'];
        }

        $diamondShape = trim((string)($metaData['diamondShape'] ?? ''));
        if (!empty($diamondShape)) {
            $tags[] = ['name' => $diamondShape, 'category' => 'Shape'];
        }

        return $tags;
    }

    private function assignAiTagsToProduct(Product $product, array $metaData, ?Category $category = null): void
    {
        $tagDefs = $this->buildAutoTagsFromAttributes($metaData);
        if ($category) {
            $typeName = trim((string) $category->name);
            if ($typeName !== '') {
                $tagDefs[] = [
                    'name' => $typeName,
                    'category' => 'Product Type',
                ];
            }
        }
        if (empty($tagDefs)) {
            return;
        }

        $syncData = [];
        foreach ($tagDefs as $def) {
            $name = trim((string)($def['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name, '');
            if ($slug === '') {
                continue;
            }

            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'category' => $def['category'] ?? null,
                    'is_active' => true,
                ]
            );

            $syncData[$tag->id] = ['source' => 'ai'];
        }

        if (!empty($syncData)) {
            $product->tags()->syncWithoutDetaching($syncData);
        }
    }

    /**
     * Generate up to 3 image variants without creating Product rows (design-session candidates).
     *
     * @param  array<string, mixed>  $data
     * @return array{variants: list<array<string, mixed>>, prompt: string}
     */
    public function generateCandidateVariants(array $data): array
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }

        $prepared = $this->prepareCandidateVariants($data);
        $prompt = $prepared['prompt'];
        $variantPrompts = array_map(fn (array $variant) => (string) $variant['prompt'], $prepared['variants']);
        $data = $prepared['variants'][0];

        $variants = [];
        $lastVariantError = null;
        $parallel = $this->generateVariantsInParallel($data, $variantPrompts);
        foreach ($variantPrompts as $variantIndex => $variantPrompt) {
            $variantData = $data;
            $variantData['prompt'] = $variantPrompt;
            try {
                $job = $parallel[$variantIndex] ?? null;
                if ($job !== null && ! $job['ok']) {
                    // One worker that failed (or vanished) leaves a gap: the others are kept, and
                    // the images already paid for are never made again.
                    throw new \Exception($job['error'] ?? 'Image generation failed.');
                }
                $variantResult = $job['result'] ?? $this->generateImageAndSave($variantData, $variantData);
                $variantResult['prompt'] = $variantPrompt;
                // A failed variant leaves a gap, so callers need to know which direction each image is.
                $variantResult['variant_index'] = $variantIndex;
                $variants[] = $variantResult;
            } catch (\Exception $e) {
                $lastVariantError = $e;
                Log::warning('Candidate variant generation failed; continuing', ['variant' => $variantIndex, 'error' => $e->getMessage()]);
            }
        }

        if ($variants === []) {
            throw $lastVariantError ?? new \Exception('Image generation failed. Please try again.');
        }

        return [
            'prompt' => $prompt,
            'variants' => $variants,
        ];
    }

    /**
     * The request for each variant image, ready to render: the design prompt from the settings
     * template, the customer's sketch as the reference image, and each variant's direction.
     *
     * @param  array<string, mixed>  $data
     * @return array{prompt: string, variants: list<array<string, mixed>>}
     */
    public function prepareCandidateVariants(array $data): array
    {
        $data['persistMode'] = 'candidate';
        $data['variantCount'] = max(1, min(3, (int) ($data['variantCount'] ?? 3)));

        $prompt = $this->designPrompt($data);
        if ($prompt === '') {
            throw new \Exception('Prompt is required.');
        }
        $data['prompt'] = $prompt;

        $sketch = $data['_sketch_image_base64'] ?? null;
        if (is_string($sketch) && $sketch !== '') {
            $data['_reference_image_base64'] = $sketch;
            $data['_reference_image_mime'] = $data['_sketch_image_mime'] ?? 'image/jpeg';
            unset($data['_sketch_image_base64'], $data['_sketch_image_mime']);
            $data['prompt'] .= "\n\nThe attached image is a photo or sketch from the customer. "
                .'Treat it as the visual brief: follow its silhouette, motif, and notable details, '
                .'and render a finished studio photograph of the jewellery described above.';
        }

        $variantCount = (int) $data['variantCount'];
        // Callers (the Design Studio) can name the direction each variant should take.
        $hints = array_values(array_filter((array) ($data['variantHints'] ?? []), 'is_string'));
        if ($hints === []) {
            $hints = self::VARIANT_STYLE_HINTS;
        }
        $variants = [];
        for ($i = 0; $i < $variantCount; $i++) {
            $variants[] = array_merge($data, [
                'prompt' => $variantCount > 1 ? $data['prompt']."\n\n".$hints[$i % count($hints)] : $data['prompt'],
            ]);
        }

        return ['prompt' => $prompt, 'variants' => $variants];
    }

    /**
     * One prepared variant (see prepareCandidateVariants), made by a queued studio job.
     *
     * @param  array<string, mixed>  $variant
     * @return array<string, mixed>
     */
    public function generateCandidateImage(array $variant): array
    {
        if (function_exists('set_time_limit')) {
            set_time_limit($this->workerTimeoutSeconds());
        }

        return $this->generateImageAndSave($variant, $variant);
    }

    /**
     * Refine a previous candidate image (single output, no Product row).
     *
     * @param  array<string, mixed>  $data  Must include editPrompt + referenceImageUrl
     * @return array{variants: list<array<string, mixed>>, prompt: string}
     */
    public function generateCandidateRefinement(array $data): array
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }

        $editPrompt = trim((string) ($data['editPrompt'] ?? ''));
        $referenceImageUrl = trim((string) ($data['referenceImageUrl'] ?? ''));
        if ($editPrompt === '') {
            throw new \Exception('A refinement instruction is required.');
        }
        if ($referenceImageUrl === '') {
            throw new \Exception('A reference image is required for refinement.');
        }

        $data['persistMode'] = 'candidate';
        $data['variantCount'] = 1;
        $data['editPrompt'] = $editPrompt;
        $data['referenceImageUrl'] = $referenceImageUrl;

        $sketchNote = '';
        $sketch = $data['_sketch_image_base64'] ?? null;
        if (is_string($sketch) && $sketch !== '') {
            $sketchNote = ' A second image is attached: it is a photo or sketch the customer supplied. '
                .'Use it only as a visual reference for the requested change. Do not replace the whole piece '
                .'with that image unless the instruction asks you to.';
        }

        if (! empty($data['editOnly'])) {
            // The design template reads as "create a ring", which makes the model redraw the piece.
            $data['prompt'] = $editPrompt.$sketchNote;
        } else {
            $prompt = $this->designPrompt($data);
            if ($prompt === '') {
                throw new \Exception('Prompt is required.');
            }

            $data['prompt'] = $prompt
                ."\n\nRefinement instruction: {$editPrompt}. The first image is the current design. "
                .'Preserve its overall composition, geometry, and framing; apply only the requested change. '
                .'Maintain consistent studio lighting (soft key light from the upper-left, subtle rim light) '
                .'and photographic perspective.'.$sketchNote;
        }

        try {
            if (! TrustedImageUrl::isTrusted($referenceImageUrl)) {
                throw new \Exception('Reference image is not on a trusted image host');
            }
            $refResponse = Http::timeout(30)->withOptions(['allow_redirects' => false])->get($referenceImageUrl);
            if ($refResponse->successful()) {
                $data['_reference_image_base64'] = base64_encode($refResponse->body());
                $data['_reference_image_mime'] = $refResponse->header('Content-Type') ?: 'image/png';
            }
        } catch (\Exception $e) {
            Log::warning('Failed to download reference image for refinement', ['error' => $e->getMessage()]);
        }
        if (empty($data['_reference_image_base64'])) {
            // Without the current image an edit would be a brand-new design.
            throw new \Exception('The current design image could not be loaded for the edit.');
        }

        $variantResult = $this->generateImageAndSave($data, $data);
        $variantResult['prompt'] = $data['prompt'];

        return [
            'prompt' => $data['prompt'],
            'variants' => [$variantResult],
        ];
    }

    public function generateImage(Request $request)
    {
        // A divergent batch makes up to 3 sequential provider calls (plus retries), which
        // routinely exceeds PHP's default 30s execution limit — raise it for this request only.
        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }

        try {
            // Decode the JSON request content into an array
            $data = json_decode($request->getContent(), true);

            // Validate required fields
            if (empty($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid request data. Please try again.',
                ], 400);
            }

            $editPrompt = trim((string) ($data['editPrompt'] ?? ''));
            $referenceImageUrl = trim((string) ($data['referenceImageUrl'] ?? ''));
            $isRefinement = $editPrompt !== '';
            $isVariantsFromReference = !$isRefinement && $referenceImageUrl !== '';
            $user = Auth::user();
            if ($user && UnverifiedDesignLimit::blocksNewDesign($user, $isRefinement || $isVariantsFromReference)) {
                return UnverifiedDesignLimit::deniedResponse();
            }

            // Check for required fields
            $requiredFields = ['metalType', 'stoneType', 'diamondShape', 'centerStoneCarat', 'totalCaratWeight'];
            $missingFields = [];

            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                    $missingFields[] = $field;
                }
            }

            // Conditional validation based on metalType
            if (isset($data['metalType']) && $data['metalType'] === 'gold') {
                if (!isset($data['goldType']) || $data['goldType'] === '' || $data['goldType'] === null) {
                    $missingFields[] = 'goldType';
                }
                if (!isset($data['goldKarat']) || $data['goldKarat'] === '' || $data['goldKarat'] === null) {
                    $missingFields[] = 'goldKarat';
                }
            }

            if (
                isset($data['metalType'], $data['stoneType'])
                && $data['metalType'] === 'platinum'
                && $data['stoneType'] === 'moissanite'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Platinum is only available with diamond.',
                ], 422);
            }

            // Conditional validation based on stoneType
            if (isset($data['stoneType']) && $data['stoneType'] === 'diamond') {
                if (!isset($data['quality']) || $data['quality'] === '' || $data['quality'] === null) {
                    $missingFields[] = 'quality';
                }
            }

            if (!empty($missingFields)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required fields: ' . implode(', ', $missingFields),
                ], 400);
            }

            // Design the prompt
            try {
                $prompt = $this->designPrompt($data);
            } catch (\Exception $e) {
                Log::error('Failed to design prompt', ['error' => $e->getMessage(), 'data' => $data]);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create prompt: ' . $e->getMessage(),
                ], 400);
            }

            if (empty($prompt)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Prompt is required.',
                ], 400);
            }

            // Append the prompt to the data array
            $data['prompt'] = $prompt;

            // Stage 6 refinement loop: a plain-text edit applied in-context to a previously generated design.
            $editPrompt = trim((string) ($data['editPrompt'] ?? ''));
            $referenceImageUrl = trim((string) ($data['referenceImageUrl'] ?? ''));
            $isRefinement = $editPrompt !== '';
            // "Generate more like this": a fresh divergent batch grounded on a picked image, no edit instruction.
            $isVariantsFromReference = !$isRefinement && $referenceImageUrl !== '';

            if ($isRefinement) {
                $data['prompt'] = $prompt
                    . "\n\nRefinement instruction: {$editPrompt}. Preserve the overall design composition, geometry, "
                    . "and framing from the reference image; apply only the requested change. Maintain consistent "
                    . "studio lighting (soft key light from the upper-left, subtle rim light) and photographic perspective.";
            } elseif ($isVariantsFromReference) {
                $data['prompt'] = $prompt
                    . "\n\nUse the attached reference image as inspiration for its overall style and materials, but "
                    . "create a genuinely fresh, distinct interpretation rather than a copy of it.";
            }

            if ($referenceImageUrl !== '') {
                try {
                    if (! TrustedImageUrl::isTrusted($referenceImageUrl)) {
                        throw new \Exception('Reference image is not on a trusted image host');
                    }
                    $refResponse = Http::timeout(30)->withOptions(['allow_redirects' => false])->get($referenceImageUrl);
                    if ($refResponse->successful()) {
                        $data['_reference_image_base64'] = base64_encode($refResponse->body());
                        $data['_reference_image_mime'] = $refResponse->header('Content-Type') ?: 'image/png';
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to download reference image for generation', ['error' => $e->getMessage()]);
                }
            }

            // Stage 4 divergent batch: up to 3 stylistically distinct variants generated per request.
            $variantCount = $isRefinement ? 1 : max(1, min(3, (int) ($data['variantCount'] ?? 1)));
            $variantPrompts = [];
            for ($i = 0; $i < $variantCount; $i++) {
                $variantPrompts[] = $variantCount > 1
                    ? $data['prompt'] . "\n\n" . self::VARIANT_STYLE_HINTS[$i % count(self::VARIANT_STYLE_HINTS)]
                    : $data['prompt'];
            }

            // Generate image(s) and save data; a single failed variant doesn't sink the whole batch.
            $variants = [];
            $lastVariantError = null;
            foreach ($variantPrompts as $variantPrompt) {
                $variantData = $data;
                $variantData['prompt'] = $variantPrompt;
                try {
                    $variantResult = $this->generateImageAndSave($variantData, $variantData);
                    $variantResult['prompt'] = $variantPrompt;
                    $variants[] = $variantResult;
                } catch (\Exception $e) {
                    $lastVariantError = $e;
                    Log::warning('Variant generation failed; continuing with remaining variants', ['error' => $e->getMessage()]);
                }
            }

            if (empty($variants)) {
                throw $lastVariantError ?? new \Exception('Image generation failed. Please try again.');
            }

            $result = $variants[0];

            return response()->json([
                'success' => true,
                'message' => 'Image generated and saved successfully.',
                'image_path' => $result['image_path'],
                'item_id' => $result['item_id'],
                'prompt' => $result['prompt'],
                'ai_model_id' => $result['ai_model_id'] ?? null,
                'provider_code' => $result['provider_code'] ?? null,
                'model_name' => $result['model_name'] ?? null,
                'variants' => array_map(fn ($v) => [
                    'image_path' => $v['image_path'],
                    'item_id' => $v['item_id'],
                    'prompt' => $v['prompt'],
                    'ai_model_id' => $v['ai_model_id'] ?? null,
                    'provider_code' => $v['provider_code'] ?? null,
                    'model_name' => $v['model_name'] ?? null,
                ], $variants),
            ]);
        } catch (\Exception $e) {
            Log::error('Image generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // Provide user-friendly error message (hide technical details)
            $errorMessage = $e->getMessage();

            // Hide technical error messages and replace with user-friendly ones
            if (
                empty($errorMessage) ||
                strpos($errorMessage, 'SQLSTATE') !== false ||
                strpos($errorMessage, 'cURL error') !== false ||
                strpos($errorMessage, 'Operation timed out') !== false ||
                strpos($errorMessage, 'Connection') !== false ||
                strpos($errorMessage, 'OpenAI API') !== false
            ) {

                // Check if it's already a user-friendly message
                if (
                    strpos($errorMessage, 'Please try') !== false ||
                    strpos($errorMessage, 'Unable to') !== false ||
                    strpos($errorMessage, 'Image generation') !== false
                ) {
                    // Keep the user-friendly message
                } else {
                    $errorMessage = 'An error occurred while generating the image. Please try again.';
                }
            }

            return response()->json([
                'success' => false,
                'message' => $errorMessage,
            ], 500);
        }
    }



    /**
     * Construct the prompt from settings: per-type key image_generation_prompt_template_{slug}, then legacy column, then global.
     */
    private function designPrompt(array $data): string
    {
        try {
            $category = Category::resolveFromPayload($data, true);
            $slug = $category?->slug ?? 'ring';

            $template = Setting::get(Setting::imagePromptKeyForSlug($slug));
            if (empty($template) && $category) {
                $legacy = is_string($category->image_prompt_template)
                    ? trim($category->image_prompt_template)
                    : '';
                $template = $legacy !== '' ? $legacy : null;
            }
            if (empty($template)) {
                $template = Setting::get(Setting::KEY_IMAGE_PROMPT_TEMPLATE);
            }

            if (empty($template)) {
                throw new \Exception('Image generation prompt template is not configured. Please contact support.');
            }

            $qualityMap = [
                'moissanites' => 'Moissanites',
                'lab_diamond_premium' => 'Lab Diamond (Premium)',
                'lab_diamond_excellent' => 'Lab Diamond (Excellent)',
                'good' => 'Good',
                'premium' => 'Premium',
                'excellent' => 'Excellent'
            ];

            $metalType = ucfirst($data['metalType'] ?? 'gold');
            $goldType = ucfirst($data['goldType'] ?? 'rose');
            $goldKarat = $data['goldKarat'] ?? '14K';
            $stoneType = ucfirst($data['stoneType'] ?? 'diamond');
            $diamondShape = $data['diamondShape'] ?? 'Round';
            $centerStoneCarat = $data['centerStoneCarat'] ?? '1';
            $ringDesign = !empty($data['ringDesign']) ? $data['ringDesign'] : '';
            $sideStoneCaratRaw = $data['sideStoneCarat'] ?? null;
            $sideStoneCarat = $sideStoneCaratRaw !== null ? floatval($sideStoneCaratRaw) : 0.0;

            $metalKey = strtolower($metalType);
            $plating = strtolower((string) ($data['goldPlating'] ?? 'none'));
            $metalDescription = match ($metalKey) {
                'gold' => $goldType . ' ' . $goldKarat . ' Gold',
                'platinum' => 'Platinum',
                default => in_array($plating, ['yellow', 'white', 'rose'], true)
                    ? 'Sterling Silver with ' . ucfirst($plating) . ' Gold plating'
                    : 'Sterling Silver',
            };

            $qualityLine = '';
            if (!empty($data['quality'])) {
                $qualityDisplay = $qualityMap[$data['quality']] ?? ucfirst($data['quality']);
                $qualityLine = "Quality: " . $qualityDisplay . "\n";
            }

            $sideStoneLine = '';
            if ($sideStoneCarat > 0) {
                $sideStoneLine = "Side stones: " . rtrim(rtrim(number_format($sideStoneCarat, 2, '.', ''), '0'), '.') . " ct\n";
            }

            $productTypeName = $category?->name ?? 'Ring';
            $productTypeSlug = $category?->slug ?? 'ring';

            return str_replace(
                [
                    '{metal}',
                    '{stone_type}',
                    '{stone_shape}',
                    '{quality}',
                    '{center_stone_carat}',
                    '{ring_design}',
                    '{design_details}',
                    '{product_type}',
                    '{product_type_slug}',
                ],
                [
                    $metalDescription,
                    $stoneType,
                    $diamondShape,
                    $qualityLine . $sideStoneLine,
                    $centerStoneCarat,
                    $ringDesign,
                    $ringDesign,
                    $productTypeName,
                    $productTypeSlug,
                ],
                $template
            );
        } catch (\Exception $e) {
            Log::error('Failed to design prompt', [
                'error' => $e->getMessage(),
                'data_keys' => array_keys($data)
            ]);
            throw new \Exception('Failed to create design prompt: ' . $e->getMessage());
        }
    }




    /**
     * Generate the image using `ai_models` + `accounts` + `providers` (see migrations).
     * Tries the default model first, then falls back to other active image models.
     */
    /**
     * Starts one worker process per variant (`studio:generate-variant`) so the images are made at the
     * same time. A worker that leaves no result (crash, timeout) counts as a failed variant: the
     * others are kept and nothing is made twice. Returns [] only when no worker produced anything at
     * all (the workers themselves are broken), and the caller then makes the images one by one.
     *
     * @param  list<string>  $variantPrompts
     * @return array<int, array{ok: bool, result?: array<string, mixed>, error?: string}>
     */
    private function generateVariantsInParallel(array $data, array $variantPrompts): array
    {
        if (count($variantPrompts) < 2 || ! config('services.studio.parallel_images', true)) {
            return [];
        }

        $keys = [];
        foreach ($variantPrompts as $index => $variantPrompt) {
            $keys[$index] = 'studio-variant:'.Str::uuid();
            Cache::put($keys[$index], ['data' => array_merge($data, ['prompt' => $variantPrompt]), 'user_id' => Auth::id()], now()->addMinutes(10));
        }

        try {
            $running = [];
            foreach ($keys as $index => $key) {
                $running[$index] = Process::path(base_path())->timeout($this->workerTimeoutSeconds())
                    ->start([\Illuminate\Support\php_binary(), 'artisan', 'studio:generate-variant', $key]);
            }
            // Each worker is waited for on its own: one that times out must not throw away the others.
            $runs = [];
            foreach ($running as $index => $process) {
                try {
                    $runs[$index] = $process->wait();
                } catch (\Illuminate\Process\Exceptions\ProcessTimedOutException $e) {
                    $runs[$index] = $e->result;
                }
            }

            $results = [];
            $missing = [];
            foreach ($keys as $index => $key) {
                $result = Cache::get($key.':result');
                if (is_array($result)) {
                    $results[$index] = $result;

                    continue;
                }
                $missing[] = $index;
                Log::warning('Parallel studio image worker returned nothing', [
                    'variant' => $index,
                    'exit_code' => $runs[$index]?->exitCode(),
                    'error' => mb_substr((string) $runs[$index]?->errorOutput(), 0, 500),
                ]);
                $results[$index] = ['ok' => false, 'error' => 'The image worker stopped before it finished.'];
            }

            if (count($missing) === count($keys)) {
                return [];
            }
            if (! array_filter($results, fn (array $result) => $result['ok'])) {
                // The providers failed (no credit, timeouts): making the same images again here would
                // only pay for them twice and keep the person waiting.
                Log::warning('All parallel studio image workers failed', [
                    'errors' => array_map(fn (array $result) => $result['error'] ?? null, $results),
                ]);
            }

            return $results;
        } catch (\Throwable $e) {
            Log::warning('Parallel studio image generation unavailable; making images one by one', ['error' => $e->getMessage()]);

            return [];
        } finally {
            foreach ($keys as $key) {
                Cache::forget($key);
                Cache::forget($key.':result');
            }
        }
    }

    /** A worker gets the image budget plus room to save the file. */
    private function workerTimeoutSeconds(): int
    {
        return $this->imageBudgetSeconds() + 20;
    }

    private function imageBudgetSeconds(): int
    {
        return max(20, (int) config('services.studio.image_budget_seconds', 90));
    }

    private function imageCallSeconds(): int
    {
        return max(10, (int) config('services.studio.image_call_seconds', 45));
    }

    /**
     * One variant, run by `studio:generate-variant` in its own process.
     *
     * @return array{ok: bool, result?: array<string, mixed>, error?: string}
     */
    public function generateVariantJob(string $key): array
    {
        $job = Cache::get($key);
        if (! is_array($job) || ! is_array($job['data'] ?? null)) {
            return ['ok' => false, 'error' => 'The image job expired.'];
        }
        if (! empty($job['user_id'])) {
            Auth::onceUsingId((int) $job['user_id']);
        }

        try {
            return ['ok' => true, 'result' => $this->generateImageAndSave($job['data'], $job['data'])];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function generateImageAndSave(array $data, $meta_data): array
    {
        $candidates = AiModel::imageGenerationCandidates();
        if ($candidates->isEmpty()) {
            throw new \Exception('No AI model is available. Configure a default image model in admin.');
        }

        $prompt = (string) ($data['prompt'] ?? '');
        $isEdit = trim((string) ($data['editPrompt'] ?? '')) !== '';
        $lastException = null;
        $rested = [];
        // One image never waits longer than the budget, however many providers are tried.
        $deadline = isset($data['_deadline_at']) ? (float) $data['_deadline_at'] : microtime(true) + $this->imageBudgetSeconds();

        foreach ($candidates as $aiModel) {
            if (! $aiModel->provider) {
                continue;
            }
            if (RetryPolicy::timeout($this->imageCallSeconds(), $deadline) === null) {
                Log::warning('Image budget used up; no more fallbacks', ['ai_model_id' => $aiModel->id]);

                break;
            }

            $providerCode = strtolower((string) $aiModel->provider->code);
            if ($isEdit && ! in_array($providerCode, [Provider::CODE_GEMINI, 'google', Provider::CODE_OPENAI], true)) {
                // This generator can't see the image being edited, so it would draw a different piece.
                Log::info('Skipping image model that cannot edit an image', ['ai_model_id' => $aiModel->id, 'provider_code' => $providerCode]);

                continue;
            }

            $account = $aiModel->resolveAccount();
            if (! $account) {
                Log::warning('Skipping image model without active account', [
                    'ai_model_id' => $aiModel->id,
                    'provider_code' => $aiModel->provider->code ?? null,
                ]);

                continue;
            }

            $scope = 'account:'.$account->id;
            $rest = ProviderGate::exhausted($scope);
            if ($rest !== null) {
                // Out of credit a moment ago: go straight to the next provider.
                $rested[] = $rest['label'];

                continue;
            }

            try {
                $callDeadline = min($deadline, microtime(true) + $this->imageCallSeconds());

                return $this->generateWithModel($aiModel, $account, $prompt, $data + ['_call_deadline_at' => $callDeadline], $meta_data);
            } catch (\Exception $e) {
                $lastException = $e;
                if ($e instanceof ProviderError && $e->restsAccount()) {
                    ProviderGate::markExhausted($scope, $providerCode.' / '.($aiModel->name ?: 'model '.$aiModel->id), $e->getMessage());
                }
                Log::warning('Image generation failed for model; trying fallback', [
                    'ai_model_id' => $aiModel->id,
                    'provider_code' => strtolower((string) $aiModel->provider->code),
                    'kind' => $e instanceof ProviderError ? $e->kind : null,
                    'status' => $e instanceof ProviderError ? $e->status : null,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($lastException === null && $rested !== []) {
            throw new ProviderError('Every image account is out of credit: '.implode(', ', $rested).'.', ProviderError::CREDIT);
        }

        throw $lastException ?? new \Exception('Image generation failed on all configured models. Please try again.');
    }

    /**
     * @return array{
     *     image_path: string,
     *     item_id: int,
     *     storage_type: string,
     *     ai_model_id: int,
     *     provider_code: string,
     *     model_name: string
     * }
     */
    private function generateWithModel(
        AiModel $aiModel,
        \App\Models\Account $account,
        string $prompt,
        array $data,
        $meta_data
    ): array {
        try {
            $providerCode = strtolower((string) $aiModel->provider->code);
            $config = is_array($aiModel->config) ? $aiModel->config : [];
            $generator = ImageGeneratorFactory::makeForProviderCode($providerCode);
            $accountId = $account->id;
            $modelName = trim((string) ($config['model_name'] ?? $aiModel->name));
            $generationOptions = ['account_id' => $accountId];
            if (isset($data['_call_deadline_at'])) {
                $generationOptions['deadline_at'] = (float) $data['_call_deadline_at'];
            }

            if ($providerCode === Provider::CODE_GEMINI || $providerCode === 'google') {
                $generationOptions['model'] = $modelName !== '' ? $modelName : 'gemini-3.1-flash-image-preview';
                $generationOptions['max_retries'] = (int) ($config['max_retries'] ?? 3);
                $generationOptions['timeout_seconds'] = (int) ($config['timeout_seconds'] ?? 120);
                $generationConfig = $config['generationConfig'] ?? $config['generation_config'] ?? null;
                if (is_array($generationConfig) && $generationConfig !== []) {
                    $generationOptions['generationConfig'] = $generationConfig;
                }
            } elseif ($providerCode === Provider::CODE_OPENAI) {
                $generationOptions['model'] = $modelName !== '' ? $modelName : 'gpt-image-2';
                $generationOptions['size'] = (string) ($config['size'] ?? '1024x1024');
                $generationOptions['n'] = (int) ($config['n'] ?? 1);
                if (! empty($config['quality'])) {
                    $generationOptions['quality'] = (string) $config['quality'];
                }
                $generationOptions['max_retries'] = (int) ($config['max_retries'] ?? 3);
                $generationOptions['timeout_seconds'] = (int) ($config['timeout_seconds'] ?? 90);
            } elseif ($providerCode === Provider::CODE_FLUX || $providerCode === 'bfl') {
                $generationOptions['model'] = $modelName !== '' ? $modelName : 'flux-2-pro-preview';
                $generationOptions['base_url'] = ! empty($config['base_url'])
                    ? rtrim((string) $config['base_url'], '/')
                    : 'https://api.bfl.ai/v1';
                $generationOptions['width'] = (int) ($config['width'] ?? 1024);
                $generationOptions['height'] = (int) ($config['height'] ?? 1024);
                $generationOptions['max_poll_seconds'] = (int) ($config['max_poll_seconds'] ?? 300);
                $generationOptions['poll_interval_seconds'] = (float) ($config['poll_interval_seconds'] ?? 0.5);
                $generationOptions['submit_timeout_seconds'] = (int) ($config['submit_timeout_seconds'] ?? 120);
                $generationOptions['poll_timeout_seconds'] = (int) ($config['poll_timeout_seconds'] ?? 60);
            } else {
                throw new \Exception('Unsupported AI provider: '.$providerCode);
            }

            // Gemini and OpenAI ground on these images; Flux ignores them.
            if (!empty($data['_reference_image_base64'] ?? null)) {
                $generationOptions['reference_image_base64'] = $data['_reference_image_base64'];
                $generationOptions['reference_image_mime'] = $data['_reference_image_mime'] ?? 'image/png';
            }
            if (!empty($data['_sketch_image_base64'] ?? null)) {
                $generationOptions['sketch_image_base64'] = $data['_sketch_image_base64'];
                $generationOptions['sketch_image_mime'] = $data['_sketch_image_mime'] ?? 'image/jpeg';
            }

            $modelName = (string) $generationOptions['model'];
            $generationResult = $generator->generate($prompt, $generationOptions);

            $result = $generationResult;
            $imageContent = null;
            if ($result->imageBinary !== null && $result->imageBinary !== '') {
                $imageContent = $result->imageBinary;
            } else {
                $imageUrl = $result->imageUrl;
                $maxDownloadRetries = 3;

                for ($attempt = 1; $attempt <= $maxDownloadRetries; $attempt++) {
                    try {
                        $imageContent = Http::timeout(60)->get($imageUrl)->body();

                        if (empty($imageContent)) {
                            throw new \Exception('Empty image content received');
                        }

                        break;
                    } catch (\Exception $e) {
                        if ($attempt === $maxDownloadRetries) {
                            if (strpos($e->getMessage(), 'timeout') !== false || strpos($e->getMessage(), 'timed out') !== false || strpos($e->getMessage(), 'cURL error 28') !== false) {
                                throw new \Exception('Image download is taking longer than expected. Please try generating again.');
                            }
                            throw new \Exception('Failed to retrieve the generated image. Please try again.');
                        }

                        sleep(min(2 * $attempt, 5));
                    }
                }

                if (empty($imageContent)) {
                    Log::error('Failed to download image after all retries', [
                        'attempts' => $maxDownloadRetries,
                    ]);
                    throw new \Exception('Unable to download the generated image. Please try generating again.');
                }
            }

            try {
                $s3Service = new S3StorageService();
                $fileName = 'designs/generated/generated_'.uniqid().'.png';

                $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

                if (! $storageResult['success']) {
                    Log::error('Failed to store generated image', [
                        'error' => $storageResult['error'] ?? 'Unknown error',
                        'storage_type' => $storageResult['storage_type'] ?? 'unknown',
                    ]);
                    throw new \Exception('Failed to save generated image: '.($storageResult['error'] ?? 'Storage service error'));
                }
            } catch (\Exception $e) {
                if (strpos($e->getMessage(), 'Failed to save') !== false) {
                    throw $e;
                }
                Log::error('Storage exception', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to save generated image. Please try again.');
            }

            $images = [
                'image_1' => $storageResult['url'],
            ];

            $persistMode = strtolower((string) ($data['persistMode'] ?? $meta_data['persistMode'] ?? 'product'));
            if ($persistMode === 'candidate') {
                $usageId = $this->recordImageGenerationUsage(
                    aiModel: $aiModel,
                    accountId: $accountId,
                    productId: null,
                    providerCode: $providerCode,
                    modelName: $modelName,
                    prompt: $prompt,
                    result: $result,
                    success: true,
                    designSessionId: isset($data['design_session_id']) ? (int) $data['design_session_id'] : null,
                );

                return [
                    'image_path' => $storageResult['url'],
                    'item_id' => null,
                    'storage_path' => $fileName,
                    'storage_type' => $storageResult['storage_type'],
                    'ai_model_id' => $aiModel->id,
                    'provider_code' => $providerCode,
                    'model_name' => $modelName,
                    'persist_mode' => 'candidate',
                    'api_usage_id' => $usageId,
                    'latency_ms' => $result->latencyMs ?? null,
                ];
            }

            $resolvedCategory = Category::resolveFromPayload($meta_data, true);
            $categoryId = $resolvedCategory?->id ?? Category::defaultRingId();

            unset(
                $meta_data['credential_id'],
                $meta_data['ai_model_id'],
                $meta_data['_reference_image_base64'],
                $meta_data['_reference_image_mime'],
                $meta_data['_sketch_image_base64'],
                $meta_data['_sketch_image_mime'],
                $meta_data['persistMode']
            );

            try {
                $item = Product::create([
                    'name' => '',
                    'user_id' => Auth::id(),
                    'category_id' => $categoryId,
                    'meta_data' => json_encode($meta_data),
                    'price' => $meta_data['price'] ?? 0,
                    'fabrication_type' => Product::FABRICATION_CO_FABRICATED,
                    'is_community_uploaded' => false,
                ]);

                $item->syncMediaCollection(\App\Models\Media::COLLECTION_PRODUCT, [
                    'image_1' => ['url' => $images['image_1'], 'type' => 'image'],
                ]);

                $this->recordImageGenerationUsage(
                    aiModel: $aiModel,
                    accountId: $accountId,
                    productId: $item->id,
                    providerCode: $providerCode,
                    modelName: $modelName,
                    prompt: $prompt,
                    result: $result,
                    success: true,
                );

                try {
                    try {
                        /** @var ProductTaggingService $taggingService */
                        $taggingService = app(ProductTaggingService::class);
                        $taggingService->assignTagsFromPrompt(
                            $item,
                            $prompt
                        );
                    } catch (\Exception $e) {
                        Log::warning('External tagging service failed; continuing with local tagging', [
                            'product_id' => $item->id,
                            'user_id' => Auth::id(),
                            'error' => $e->getMessage(),
                        ]);
                    }

                    $this->assignAiTagsToProduct($item, (array) $meta_data, $resolvedCategory);
                } catch (\Exception $e) {
                    Log::error('Failed to auto-assign AI tags to generated product', [
                        'product_id' => $item->id,
                        'user_id' => Auth::id(),
                        'error' => $e->getMessage(),
                    ]);
                }

                return [
                    'image_path' => $storageResult['url'],
                    'item_id' => $item->id,
                    'storage_type' => $storageResult['storage_type'],
                    'ai_model_id' => $aiModel->id,
                    'provider_code' => $providerCode,
                    'model_name' => $modelName,
                    'persist_mode' => 'product',
                ];
            } catch (\Exception $e) {
                Log::error('Failed to save product to database', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to save product information. Please try again.');
            }
        } catch (\Exception $e) {
            $this->recordImageGenerationUsage(
                aiModel: $aiModel,
                accountId: $account->id,
                productId: null,
                providerCode: strtolower((string) ($aiModel->provider->code ?? '')),
                modelName: $modelName ?? $aiModel->name,
                prompt: $prompt,
                result: isset($result) ? $result : null,
                success: false,
                errorMessage: $e->getMessage(),
                statusCode: $e instanceof ProviderError ? $e->status : null,
                designSessionId: isset($data['design_session_id']) ? (int) $data['design_session_id'] : null,
            );

            throw $e;
        }
    }

    private function recordImageGenerationUsage(
        AiModel $aiModel,
        ?int $accountId,
        ?int $productId,
        string $providerCode,
        string $modelName,
        string $prompt,
        ?object $result,
        bool $success,
        ?string $errorMessage = null,
        ?int $statusCode = null,
        ?int $designSessionId = null,
    ): ?int {
        try {
            $endpoint = null;
            if ($providerCode === Provider::CODE_OPENAI) {
                $endpoint = 'openai:/v1/images/generations';
            } elseif ($providerCode === Provider::CODE_GEMINI || $providerCode === 'google') {
                $endpoint = 'gemini:generateContent';
            } elseif ($providerCode === Provider::CODE_FLUX || $providerCode === 'bfl') {
                $endpoint = 'flux:submit+poll';
            }

            $safeRequest = $result ? $this->sanitizeApiUsageJson($result->request ?? null) : null;
            $safeResponse = $result ? $this->sanitizeApiUsageJson($result->response ?? null) : null;

            $usage = ApiUsage::create([
                'user_id' => Auth::id(),
                'ai_model_id' => $aiModel->id,
                'account_id' => $accountId,
                'product_id' => $productId,
                'design_session_id' => $designSessionId,
                'kind' => 'image_generation',
                'endpoint' => $endpoint,
                'provider_code' => $providerCode !== '' ? $providerCode : null,
                'model_name' => trim($modelName) !== '' ? $modelName : null,
                'prompt_length' => (int) mb_strlen($prompt),
                'images_count' => $success ? 1 : 0,
                'success' => $success,
                'status_code' => $result->statusCode ?? $statusCode,
                'latency_ms' => $result->latencyMs ?? null,
                'error_message' => $success ? null : $errorMessage,
                'request_json' => $safeRequest,
                'response_json' => $safeResponse,
                'input_tokens' => $result->inputTokens ?? null,
                'output_tokens' => $result->outputTokens ?? null,
                'total_tokens' => $result->totalTokens ?? null,
                'cost_usd' => $result->costUsd ?? null,
            ]);

            return (int) $usage->id;
        } catch (\Exception $e) {
            Log::warning('Failed to record image generation usage', [
                'user_id' => Auth::id(),
                'ai_model_id' => $aiModel->id,
                'provider_code' => $providerCode,
                'success' => $success,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function sendEmail(Request $request)
    {
        // Validate the request
        $request->validate([
            'email' => 'required|email',
            'goldType' => 'required|string',
            'goldKarat' => 'required|string',
            'ringSize' => 'required|string',
            'diamondShape' => 'required|string',
            'generatedImageUrl' => 'required|string',
            'quality' => 'required|string',
            'centerStoneCarat' => 'nullable|string',
            'totalCaratWeight' => 'nullable|string',
            'ringDesign' => 'nullable|string',
        ]);

        try {
            // Extract order from the request
            $email = $request->input('email');
            $order = $request->except(['email']);

            // Prepare email details
            // Mail::send('emails.order', ['order' => $order], function ($message) use ($email) {
            //     $message->to($email)
            //         ->subject('Your Ring Design Details');
            // });

            $mail = Mail::to('hasnat.kbsolutions@gmail.com')->cc($email)->send(new OrderMail($order, 'design'));


            return response()->json(['success' => true, 'message' => 'Email sent successfully!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
