<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GeneratedImage;
use App\Models\Product;
use App\Models\Category;
use App\Models\Tag;
use App\Models\ApiUsage;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Services\S3StorageService;
use App\Models\Setting;
use App\Models\AiModel;
use App\Models\Provider;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Services\Ai\ImageGeneration\ImageGeneratorFactory;
use App\Services\ProductTaggingService;


class ImageGenerationController extends Controller
{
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
        }

        $stoneType = strtolower((string)($metaData['stoneType'] ?? ''));
        if (in_array($stoneType, ['diamond', 'moissanite'], true)) {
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

            $slug = Str::slug($name);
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

    public function generateImage(Request $request)
    {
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

            // Generate image and save data
            $result = $this->generateImageAndSave($data, $data);

            return response()->json([
                'success' => true,
                'message' => 'Image generated and saved successfully.',
                'image_path' => $result['image_path'],
                'item_id' => $result['item_id'],
                'prompt' => $prompt,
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

            $metalDescription = strtolower($metalType) === 'gold'
                ? $goldType . ' ' . $goldKarat . ' Gold'
                : 'Sterling Silver';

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
     */
    private function generateImageAndSave(array $data, $meta_data): array
    {
        try {
            $modelId = null;
            if (!empty($data['credential_id'])) {
                $modelId = (int) $data['credential_id'];
            } elseif (!empty($data['ai_model_id'])) {
                $modelId = (int) $data['ai_model_id'];
            }

            $aiModel = AiModel::resolveForImageGeneration($modelId);
            if (!$aiModel || !$aiModel->provider) {
                throw new \Exception('No AI model is available. Configure a default in admin or pass a valid ai_model id.');
            }

            $account = $aiModel->resolveAccount();
            if (!$account) {
                throw new \Exception('No API account is linked to this AI model. Configure accounts in admin.');
            }

            $providerCode = strtolower((string) $aiModel->provider->code);
            $config = is_array($aiModel->config) ? $aiModel->config : [];
            $generator = ImageGeneratorFactory::makeForProviderCode($providerCode);
            $accountId = $account->id;
            $modelName = null;
            $generationResult = null;

            if ($providerCode === Provider::CODE_GEMINI || $providerCode === 'google') {
                $modelName = !empty($config['model_name'])
                    ? (string) $config['model_name']
                    : (string) $aiModel->name;
                $modelName = trim($modelName) !== '' ? $modelName : 'gemini-3.1-flash-image-preview';

                $geminiOptions = [
                    'account_id' => $accountId,
                    'model' => $modelName,
                    'max_retries' => 3,
                    'timeout_seconds' => 120,
                ];
                $generationConfig = $config['generationConfig'] ?? $config['generation_config'] ?? null;
                if (is_array($generationConfig) && $generationConfig !== []) {
                    $geminiOptions['generationConfig'] = $generationConfig;
                }

                $generationResult = $generator->generate((string) $data['prompt'], $geminiOptions);
            } elseif ($providerCode === Provider::CODE_OPENAI) {
                $modelName = !empty($config['model_name'])
                    ? (string) $config['model_name']
                    : (string) $aiModel->name;
                $modelName = trim($modelName) !== '' ? $modelName : 'dall-e-3';

                $generationResult = $generator->generate((string) $data['prompt'], [
                    'account_id' => $accountId,
                    'model' => $modelName,
                    'size' => '1024x1024',
                    'style' => 'natural',
                    'quality' => 'hd',
                    'n' => 1,
                    'max_retries' => 3,
                    'timeout_seconds' => 90,
                ]);
            } elseif ($providerCode === Provider::CODE_FLUX || $providerCode === 'bfl') {
                $modelName = !empty($config['model_name'])
                    ? (string) $config['model_name']
                    : (string) $aiModel->name;
                $modelName = trim($modelName) !== '' ? $modelName : 'flux-2-pro-preview';
                $baseUrl = !empty($config['base_url']) ? (string) $config['base_url'] : 'https://api.bfl.ai/v1';
                $width = isset($config['width']) ? (int) $config['width'] : 1024;
                $height = isset($config['height']) ? (int) $config['height'] : 1024;

                $generationResult = $generator->generate((string) $data['prompt'], [
                    'account_id' => $accountId,
                    'model' => $modelName,
                    'base_url' => $baseUrl,
                    'width' => $width,
                    'height' => $height,
                    'max_poll_seconds' => 300,
                    'poll_interval_seconds' => 0.5,
                    'submit_timeout_seconds' => 120,
                    'poll_timeout_seconds' => 60,
                ]);
            } else {
                throw new \Exception('Unsupported AI provider: ' . $providerCode);
            }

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
                                throw new \Exception("Image download is taking longer than expected. Please try generating again.");
                            }
                            throw new \Exception("Failed to retrieve the generated image. Please try again.");
                        }

                        sleep(min(2 * $attempt, 5));
                    }
                }

                if (empty($imageContent)) {
                    Log::error('Failed to download image after all retries', [
                        'attempts' => $maxDownloadRetries
                    ]);
                    throw new \Exception("Unable to download the generated image. Please try generating again.");
                }
            }

            // Use S3 storage service with fallback
            try {
                $s3Service = new S3StorageService();
                $fileName = 'designs/generated/generated_' . uniqid() . '.png';

                $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

                if (!$storageResult['success']) {
                    Log::error('Failed to store generated image', [
                        'error' => $storageResult['error'] ?? 'Unknown error',
                        'storage_type' => $storageResult['storage_type'] ?? 'unknown'
                    ]);
                    throw new \Exception('Failed to save generated image: ' . ($storageResult['error'] ?? 'Storage service error'));
                }
            } catch (\Exception $e) {
                // Re-throw if it's already our custom exception
                if (strpos($e->getMessage(), 'Failed to save') !== false) {
                    throw $e;
                }
                Log::error('Storage exception', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to save generated image. Please try again.');
            }

            $images = [
                'image_1' => $storageResult['url'], // Store full URL (S3 or local) including base path
            ];

            $resolvedCategory = Category::resolveFromPayload($meta_data, true);
            $categoryId = $resolvedCategory?->id ?? Category::defaultRingId();

            try {
                $item = Product::create([
                    'name' => '',
                    'user_id' => Auth::id(),
                    'category_id' => $categoryId,
                    'meta_data' => json_encode($meta_data), // Only store description
                    'price' => $meta_data['price'] ?? 0,
                    'is_community_uploaded' => false,
                ]);

                $item->syncMediaCollection(\App\Models\Media::COLLECTION_PRODUCT, [
                    'image_1' => ['url' => $images['image_1'], 'type' => 'image'],
                ]);

                try {
                    $endpoint = null;
                    if ($providerCode === Provider::CODE_OPENAI) {
                        $endpoint = 'openai:/v1/images/generations';
                    } elseif ($providerCode === Provider::CODE_GEMINI || $providerCode === 'google') {
                        $endpoint = 'gemini:generateContent';
                    } elseif ($providerCode === Provider::CODE_FLUX || $providerCode === 'bfl') {
                        $endpoint = 'flux:submit+poll';
                    }

                    $safeRequest = $this->sanitizeApiUsageJson($result->request);
                    $safeResponse = $this->sanitizeApiUsageJson($result->response);

                    ApiUsage::create([
                        'user_id' => Auth::id(),
                        'ai_model_id' => $aiModel->id ?? null,
                        'account_id' => $accountId ?? null,
                        'product_id' => $item->id ?? null,
                        'kind' => 'image_generation',
                        'endpoint' => $endpoint,
                        'provider_code' => $providerCode !== '' ? $providerCode : null,
                        'model_name' => is_string($modelName) && trim($modelName) !== '' ? $modelName : null,
                        'prompt_length' => (int) mb_strlen((string) ($data['prompt'] ?? '')),
                        'images_count' => 1,
                        'success' => true,
                        'status_code' => $result->statusCode,
                        'latency_ms' => $result->latencyMs,
                        'request_json' => $safeRequest,
                        'response_json' => $safeResponse,
                        'input_tokens' => $result->inputTokens,
                        'output_tokens' => $result->outputTokens,
                        'total_tokens' => $result->totalTokens,
                        'cost_usd' => $result->costUsd,
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Failed to record image generation usage', [
                        'user_id' => Auth::id(),
                        'ai_model_id' => $aiModel->id ?? null,
                        'provider_code' => $providerCode ?? null,
                        'error' => $e->getMessage(),
                    ]);
                }

                try {
                    try {
                        /** @var ProductTaggingService $taggingService */
                        $taggingService = app(ProductTaggingService::class);
                        $taggingService->assignTagsFromPrompt(
                            $item,
                            (string) ($data['prompt'] ?? '')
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
                    'storage_type' => $storageResult['storage_type']
                ];
            } catch (\Exception $e) {
                Log::error('Failed to save product to database', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to save product information. Please try again.');
            }

        } catch (\Exception $e) {
            // Log and re-throw to be caught by the main try-catch
            Log::error('Image generation failed in generateImageAndSave', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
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
