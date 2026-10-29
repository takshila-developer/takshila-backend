<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ImageGenerationController;
use App\Models\Category;
use App\Models\DesignCandidate;
use App\Models\DesignMessage;
use App\Models\DesignSession;
use App\Models\Product;
use App\Services\Design\DesignChatService;
use App\Support\UnverifiedDesignLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class DesignSessionController extends Controller
{
    private const DIRECTION_META = [
        ['letter' => 'A', 'key' => 'timeless', 'title' => 'Timeless'],
        ['letter' => 'B', 'key' => 'modern', 'title' => 'Modern'],
        ['letter' => 'C', 'key' => 'signature', 'title' => 'Signature'],
    ];

    public function index(Request $request)
    {
        $perPage = min(50, max(1, (int) $request->input('per_page', 30)));

        $sessions = DesignSession::query()
            ->where('user_id', Auth::id())
            ->where('status', '!=', DesignSession::STATUS_ABANDONED)
            ->with(['candidates' => function ($q) {
                $q->where('status', '!=', DesignCandidate::STATUS_DISCARDED)
                    ->orderBy('sort_order')
                    ->orderBy('id');
            }])
            ->orderByDesc('updated_at')
            ->limit($perPage)
            ->get();

        $items = $sessions->map(function (DesignSession $session) {
            $thumb = null;
            if ($session->selected_candidate_id) {
                $selected = $session->candidates->firstWhere('id', $session->selected_candidate_id);
                $thumb = $selected?->image_url;
            }
            if (! $thumb) {
                $thumb = $session->candidates->first()?->image_url;
            }

            $title = $session->title
                ?: (is_string($session->brief_prompt) && trim($session->brief_prompt) !== ''
                    ? \Illuminate\Support\Str::limit(trim($session->brief_prompt), 48)
                    : 'Untitled design');

            $statusLabel = match ($session->status) {
                DesignSession::STATUS_DRAFT, DesignSession::STATUS_CHATTING => 'Draft',
                DesignSession::STATUS_DIRECTING => 'Directions ready',
                DesignSession::STATUS_REFINING => 'Refining',
                DesignSession::STATUS_SELECTED => $session->product_id ? 'Finalizing' : 'Selected',
                default => ucfirst((string) $session->status),
            };

            return [
                'id' => $session->public_id ?: (string) $session->id,
                'title' => $title,
                'status' => $session->status,
                'status_label' => $statusLabel,
                'image_url' => $thumb,
                'product_type_slug' => $session->product_type_slug,
                'category_slug' => $session->category_slug,
                'product_id' => $session->product_id,
                'updated_at' => $session->updated_at?->toIso8601String(),
                'created_at' => $session->created_at?->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'sessions' => $items,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'category_slug' => ['nullable', 'string', 'max:64'],
            'product_type_slug' => ['nullable', 'string', 'max:64'],
            'brief_prompt' => ['nullable', 'string', 'max:4000'],
            'piece_type' => ['nullable', 'string', 'max:64'],
            'feeling' => ['nullable', 'string', 'max:64'],
        ]);

        $user = Auth::user();
        if ($user && UnverifiedDesignLimit::blocksNewDesign($user, false)) {
            return UnverifiedDesignLimit::deniedResponse();
        }

        $category = Category::resolveFromPayload([
            'product_type_id' => $data['category_id'] ?? null,
            'product_type_slug' => $data['product_type_slug'] ?? null,
            'category_slug' => $data['category_slug'] ?? null,
        ], true);

        $session = DesignSession::create([
            'user_id' => Auth::id(),
            'status' => DesignSession::STATUS_DRAFT,
            'category_id' => $category?->id ?? Category::defaultRingId(),
            'category_slug' => $data['category_slug'] ?? null,
            'product_type_slug' => $data['product_type_slug'] ?? $category?->slug,
            'brief_prompt' => $data['brief_prompt'] ?? null,
            'piece_type' => $data['piece_type'] ?? null,
            'feeling' => $data['feeling'] ?? null,
            'meta' => [],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->serializeSession($session->fresh(['messages', 'candidates'])),
        ], 201);
    }

    public function show(string $id)
    {
        $session = $this->ownedSession($id);
        $session->load(['messages', 'candidates']);

        return response()->json([
            'success' => true,
            'data' => $this->serializeSession($session),
        ]);
    }

    public function messages(Request $request, string $id, DesignChatService $chat)
    {
        $session = $this->ownedSession($id);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:4000'],
            'piece_type' => ['nullable', 'string', 'max:64'],
            'feeling' => ['nullable', 'string', 'max:64'],
        ]);

        $content = trim($data['content']);
        if ($content === '') {
            return response()->json([
                'success' => false,
                'message' => 'Message cannot be empty.',
            ], 422);
        }

        if (! empty($data['piece_type'])) {
            $session->piece_type = $data['piece_type'];
        }
        if (! empty($data['feeling'])) {
            $session->feeling = $data['feeling'];
        }
        if (! $session->brief_prompt) {
            $session->brief_prompt = $content;
        } else {
            $session->brief_prompt = trim($session->brief_prompt."\n".$content);
        }
        $session->status = DesignSession::STATUS_CHATTING;
        $session->save();

        $userMessage = DesignMessage::create([
            'design_session_id' => $session->id,
            'role' => DesignMessage::ROLE_USER,
            'content' => $content,
            'payload' => [
                'piece_type' => $data['piece_type'] ?? null,
                'feeling' => $data['feeling'] ?? null,
            ],
        ]);

        $history = $session->messages()->orderBy('id')->get();
        $structured = $chat->reply($session, $content, $history);

        if (! empty($structured['piece_type'])) {
            $session->piece_type = $structured['piece_type'];
            // The AI reads the full brief (not just keywords), so let its classification
            // correct the session's actual generation category, not just this display field.
            $resolvedCategory = Category::resolveFromPayload([
                'product_type_slug' => strtolower($structured['piece_type']),
            ], false);
            if ($resolvedCategory) {
                $session->category_id = $resolvedCategory->id;
                $session->product_type_slug = $resolvedCategory->slug;
            }
        }
        if (! empty($structured['feeling'])) {
            $session->feeling = $structured['feeling'];
        }
        $session->save();

        $assistantMessage = DesignMessage::create([
            'design_session_id' => $session->id,
            'role' => DesignMessage::ROLE_ASSISTANT,
            'content' => $structured['reply'],
            'payload' => [
                'piece_type' => $structured['piece_type'],
                'feeling' => $structured['feeling'],
                'ready_to_generate' => $structured['ready_to_generate'],
                'suggested_chips' => $structured['suggested_chips'],
            ],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'session' => $this->serializeSession($session->fresh(['messages', 'candidates'])),
                'user_message' => $this->serializeMessage($userMessage),
                'assistant_message' => $this->serializeMessage($assistantMessage),
                'ready_to_generate' => (bool) $structured['ready_to_generate'],
            ],
        ]);
    }

    public function generate(Request $request, string $id)
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }

        $session = $this->ownedSession($id);
        $user = Auth::user();
        if ($user && UnverifiedDesignLimit::blocksNewDesign($user, $session->candidates()->exists())) {
            return UnverifiedDesignLimit::deniedResponse();
        }

        $data = $request->validate([
            'prompt' => ['nullable', 'string', 'max:4000'],
            'metalType' => ['nullable', 'string', 'in:gold,silver,platinum'],
            'goldType' => ['nullable', 'string', 'in:rose,yellow,white'],
            'goldKarat' => ['nullable', 'string', 'in:10K,14K,18K'],
            'stoneType' => ['nullable', 'string', 'in:diamond,moissanite,sapphire'],
            'diamondShape' => ['nullable', 'string', 'max:64'],
            'quality' => ['nullable', 'string', 'max:64'],
            'centerStoneCarat' => ['nullable', 'numeric', 'min:0'],
            'totalCaratWeight' => ['nullable', 'numeric', 'min:0'],
            'variantCount' => ['nullable', 'integer', 'min:1', 'max:3'],
            'reference_image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:8192'],
        ]);

        $prompt = trim((string) ($data['prompt'] ?? ''));
        if ($prompt === '') {
            $prompt = trim((string) $session->brief_prompt);
        }
        if ($prompt === '') {
            return response()->json([
                'success' => false,
                'message' => 'Add a design brief before generating.',
            ], 422);
        }

        $session->brief_prompt = $prompt;
        $session->save();

        $payload = $this->buildGeneratePayload($session, $data, $prompt);
        $this->applyUploadedReference($request, $payload);

        try {
            /** @var ImageGenerationController $imageController */
            $imageController = app(ImageGenerationController::class);
            $batch = $imageController->generateCandidateVariants($payload);
        } catch (\Throwable $e) {
            Log::error('Design session generate failed', [
                'session_id' => $session->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Image generation failed. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }

        $session->candidates()
            ->where('kind', DesignCandidate::KIND_DIRECTION)
            ->where('status', DesignCandidate::STATUS_ACTIVE)
            ->update(['status' => DesignCandidate::STATUS_DISCARDED]);

        $created = [];
        foreach ($batch['variants'] as $index => $variant) {
            $meta = self::DIRECTION_META[$index] ?? [
                'letter' => chr(65 + $index),
                'key' => 'direction_'.($index + 1),
                'title' => 'Direction '.chr(65 + $index),
            ];

            $candidate = DesignCandidate::create([
                'design_session_id' => $session->id,
                'kind' => DesignCandidate::KIND_DIRECTION,
                'label' => $meta['title'],
                'direction_key' => $meta['key'],
                'prompt_used' => $variant['prompt'] ?? $batch['prompt'],
                'image_url' => $variant['image_path'] ?? null,
                'storage_path' => $variant['storage_path'] ?? null,
                'status' => DesignCandidate::STATUS_ACTIVE,
                'generation_meta' => [
                    'ai_model_id' => $variant['ai_model_id'] ?? null,
                    'provider_code' => $variant['provider_code'] ?? null,
                    'model_name' => $variant['model_name'] ?? null,
                    'letter' => $meta['letter'],
                ],
                'sort_order' => $index,
            ]);
            $created[] = $candidate;
        }

        $session->status = DesignSession::STATUS_DIRECTING;
        $meta = is_array($session->meta) ? $session->meta : [];
        $meta['last_generate_prompt'] = $batch['prompt'];
        $meta['generate_payload'] = [
            'metalType' => $payload['metalType'],
            'stoneType' => $payload['stoneType'],
            'diamondShape' => $payload['diamondShape'],
            'goldType' => $payload['goldType'] ?? null,
            'goldKarat' => $payload['goldKarat'] ?? null,
        ];
        $session->meta = $meta;
        $session->save();

        DesignMessage::create([
            'design_session_id' => $session->id,
            'role' => DesignMessage::ROLE_ASSISTANT,
            'content' => 'Here are three directions. Choose the one that feels closest and we\'ll refine it together.',
            'payload' => [
                'type' => 'directions_ready',
                'candidate_ids' => array_map(fn (DesignCandidate $c) => $c->id, $created),
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Directions generated.',
            'data' => [
                'session' => $this->serializeSession($session->fresh(['messages', 'candidates'])),
                'candidates' => array_map(fn (DesignCandidate $c) => $this->serializeCandidate($c), $created),
            ],
        ]);
    }

    /**
     * Mark a direction/version as the active selection.
     * Pass promote=true to create/update the Product (used when leaving Refine for materials).
     */
    public function select(Request $request, string $id)
    {
        $session = $this->ownedSession($id);

        $data = $request->validate([
            'candidate_id' => ['required', 'integer'],
            'promote' => ['sometimes', 'boolean'],
        ]);

        $candidate = DesignCandidate::query()
            ->where('design_session_id', $session->id)
            ->whereKey($data['candidate_id'])
            ->first();

        if (! $candidate || ! $candidate->image_url) {
            return response()->json([
                'success' => false,
                'message' => 'Candidate not found.',
            ], 404);
        }

        $promote = (bool) ($data['promote'] ?? false);

        $session->candidates()
            ->where('status', DesignCandidate::STATUS_SELECTED)
            ->update(['status' => DesignCandidate::STATUS_ACTIVE]);

        $candidate->status = DesignCandidate::STATUS_SELECTED;
        $candidate->save();

        $session->selected_candidate_id = $candidate->id;
        $session->status = $promote
            ? DesignSession::STATUS_SELECTED
            : DesignSession::STATUS_REFINING;
        $session->save();

        DesignMessage::create([
            'design_session_id' => $session->id,
            'role' => DesignMessage::ROLE_ASSISTANT,
            'content' => $promote
                ? 'Your design is locked. Continue to materials when you are ready.'
                : "Great choice. ‘{$candidate->label}’ is your v1. Tell me anything you'd like to change and I'll make a new version each time.",
            'payload' => [
                'type' => $promote ? 'promoted' : 'direction_selected',
                'candidate_id' => $candidate->id,
            ],
        ]);

        $product = null;
        if ($promote) {
            try {
                $product = $this->promoteCandidateToProduct($session, $candidate);
            } catch (\Throwable $e) {
                Log::error('Failed to promote design candidate', [
                    'session_id' => $session->id,
                    'candidate_id' => $candidate->id,
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Could not save the selected design.',
                ], 500);
            }
        }

        $image = $candidate->image_url;

        return response()->json([
            'success' => true,
            'message' => $promote ? 'Design promoted to product.' : 'Direction selected.',
            'data' => [
                'session' => $this->serializeSession($session->fresh(['messages', 'candidates'])),
                'product' => $product ? [
                    'id' => $product->id,
                    'image' => $image,
                    'images' => [$image],
                ] : null,
                'product_id' => $product?->id,
                'image_url' => $image,
                'candidate_id' => $candidate->id,
            ],
        ]);
    }

    /**
     * AI-suggested product names for the selected (or given) direction.
     */
    public function suggestNames(Request $request, string $id, DesignChatService $chat)
    {
        $session = $this->ownedSession($id);

        $data = $request->validate([
            'candidate_id' => ['nullable', 'integer'],
        ]);

        $candidate = null;
        if (! empty($data['candidate_id'])) {
            $candidate = DesignCandidate::query()
                ->where('design_session_id', $session->id)
                ->whereKey($data['candidate_id'])
                ->first();
        }
        if (! $candidate && $session->selected_candidate_id) {
            $candidate = DesignCandidate::query()
                ->where('design_session_id', $session->id)
                ->whereKey($session->selected_candidate_id)
                ->first();
        }

        $names = $chat->suggestNames($session, $candidate);

        return response()->json([
            'success' => true,
            'data' => [
                'names' => $names,
            ],
        ]);
    }

    /**
     * Refine the selected (or given) candidate into a new version candidate.
     */
    public function refine(Request $request, string $id)
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }

        $session = $this->ownedSession($id);
        $user = Auth::user();
        if ($user && UnverifiedDesignLimit::blocksNewDesign($user, true)) {
            return UnverifiedDesignLimit::deniedResponse();
        }

        $data = $request->validate([
            'edit_prompt' => ['required', 'string', 'max:2000'],
            'candidate_id' => ['nullable', 'integer'],
            'reference_image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:8192'],
        ]);

        $editPrompt = trim($data['edit_prompt']);
        $base = null;
        if (! empty($data['candidate_id'])) {
            $base = DesignCandidate::query()
                ->where('design_session_id', $session->id)
                ->whereKey($data['candidate_id'])
                ->first();
        }
        if (! $base && $session->selected_candidate_id) {
            $base = DesignCandidate::query()
                ->where('design_session_id', $session->id)
                ->whereKey($session->selected_candidate_id)
                ->first();
        }
        if (! $base) {
            $base = $session->candidates()
                ->where('status', '!=', DesignCandidate::STATUS_DISCARDED)
                ->orderByDesc('id')
                ->first();
        }

        if (! $base || ! $base->image_url) {
            return response()->json([
                'success' => false,
                'message' => 'Select a direction before refining.',
            ], 422);
        }

        $payload = $this->buildGeneratePayload(
            $session,
            [],
            trim((string) ($session->brief_prompt ?: $base->prompt_used ?: 'jewellery design'))
        );
        $payload['editPrompt'] = $editPrompt;
        $payload['referenceImageUrl'] = $base->image_url;
        $payload['variantCount'] = 1;
        $hadReference = $this->applyUploadedReference($request, $payload);

        try {
            /** @var ImageGenerationController $imageController */
            $imageController = app(ImageGenerationController::class);
            $batch = $imageController->generateCandidateRefinement($payload);
        } catch (\Throwable $e) {
            Log::error('Design session refine failed', [
                'session_id' => $session->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Refinement failed. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }

        $variant = $batch['variants'][0] ?? null;
        if (! $variant || empty($variant['image_path'])) {
            return response()->json([
                'success' => false,
                'message' => 'Refinement failed. Please try again.',
            ], 500);
        }

        $versionCount = $session->candidates()
            ->where('kind', DesignCandidate::KIND_VERSION)
            ->count();
        $versionLabel = 'v'.($versionCount + 2); // v1 is the selected direction

        $candidate = DesignCandidate::create([
            'design_session_id' => $session->id,
            'parent_candidate_id' => $base->id,
            'kind' => DesignCandidate::KIND_VERSION,
            'label' => $versionLabel,
            'direction_key' => $base->direction_key,
            'prompt_used' => $variant['prompt'] ?? $batch['prompt'],
            'image_url' => $variant['image_path'],
            'storage_path' => $variant['storage_path'] ?? null,
            'status' => DesignCandidate::STATUS_SELECTED,
            'generation_meta' => [
                'ai_model_id' => $variant['ai_model_id'] ?? null,
                'provider_code' => $variant['provider_code'] ?? null,
                'model_name' => $variant['model_name'] ?? null,
                'edit_prompt' => $editPrompt,
                'note' => mb_strlen($editPrompt) > 60
                    ? mb_substr($editPrompt, 0, 57).'…'
                    : $editPrompt,
            ],
            'sort_order' => $versionCount + 1,
        ]);

        $session->candidates()
            ->where('id', '!=', $candidate->id)
            ->where('status', DesignCandidate::STATUS_SELECTED)
            ->update(['status' => DesignCandidate::STATUS_ACTIVE]);

        $session->selected_candidate_id = $candidate->id;
        $session->status = DesignSession::STATUS_REFINING;
        $session->save();

        DesignMessage::create([
            'design_session_id' => $session->id,
            'role' => DesignMessage::ROLE_USER,
            'content' => $editPrompt,
            'payload' => [
                'type' => 'refine_request',
                'had_reference_image' => $hadReference,
            ],
        ]);

        DesignMessage::create([
            'design_session_id' => $session->id,
            'role' => DesignMessage::ROLE_ASSISTANT,
            'content' => "Here's {$versionLabel}: {$editPrompt}. Everything else is kept as it was.",
            'payload' => [
                'type' => 'version_created',
                'candidate_id' => $candidate->id,
                'version_label' => $versionLabel,
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'New version created.',
            'data' => [
                'session' => $this->serializeSession($session->fresh(['messages', 'candidates'])),
                'candidate' => $this->serializeCandidate($candidate),
            ],
        ]);
    }

    private function promoteCandidateToProduct(DesignSession $session, DesignCandidate $candidate): Product
    {
        return DB::transaction(function () use ($session, $candidate) {
            $meta = is_array($session->meta) ? $session->meta : [];
            $generatePayload = is_array($meta['generate_payload'] ?? null) ? $meta['generate_payload'] : [];

            $productMeta = array_merge($generatePayload, [
                'ringDesign' => $session->brief_prompt,
                'design_session_id' => $session->id,
                'design_candidate_id' => $candidate->id,
                'direction_key' => $candidate->direction_key,
                'prompt' => $candidate->prompt_used,
            ]);

            if ($session->product_id) {
                $product = Product::query()
                    ->whereKey($session->product_id)
                    ->where('user_id', Auth::id())
                    ->first();
                if ($product) {
                    $product->meta_data = json_encode($productMeta);
                    $product->category_id = $session->category_id ?? $product->category_id;
                    if ($session->title) {
                        $product->name = $session->title;
                    }
                    $product->save();
                    $product->syncMediaCollection(\App\Models\Media::COLLECTION_PRODUCT, [
                        'image_1' => ['url' => $candidate->image_url, 'type' => 'image'],
                    ]);

                    $session->selected_candidate_id = $candidate->id;
                    $session->status = DesignSession::STATUS_SELECTED;
                    $session->save();

                    return $product;
                }
            }

            $product = Product::create([
                'name' => $session->title ?: '',
                'user_id' => Auth::id(),
                'category_id' => $session->category_id ?? Category::defaultRingId(),
                'meta_data' => json_encode($productMeta),
                'price' => 0,
                'fabrication_type' => Product::FABRICATION_CO_FABRICATED,
                'is_community_uploaded' => false,
            ]);

            $product->syncMediaCollection(\App\Models\Media::COLLECTION_PRODUCT, [
                'image_1' => ['url' => $candidate->image_url, 'type' => 'image'],
            ]);

            $session->selected_candidate_id = $candidate->id;
            $session->product_id = $product->id;
            $session->status = DesignSession::STATUS_SELECTED;
            $session->save();

            return $product;
        });
    }

    /**
     * Attach a customer photo or sketch to the generation payload.
     * The bytes stay on the request only; they are not written to the session.
     */
    private function applyUploadedReference(Request $request, array &$payload): bool
    {
        $file = $request->file('reference_image');
        if (! $file || ! $file->isValid()) {
            return false;
        }

        $bytes = $file->get();
        if (! is_string($bytes) || $bytes === '') {
            return false;
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            $mime = 'image/jpeg';
        }

        $payload['_sketch_image_base64'] = base64_encode($bytes);
        $payload['_sketch_image_mime'] = $mime;

        return true;
    }

    private function ownedSession(string $id): DesignSession
    {
        $session = DesignSession::findOwnedForUser($id, (int) Auth::id());
        if (! $session) {
            abort(404);
        }

        return $session;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildGeneratePayload(DesignSession $session, array $data, string $prompt): array
    {
        $meta = is_array($session->meta) ? $session->meta : [];
        $prev = is_array($meta['generate_payload'] ?? null) ? $meta['generate_payload'] : [];

        $metalType = $data['metalType'] ?? $prev['metalType'] ?? 'gold';
        $stoneType = $data['stoneType'] ?? $prev['stoneType'] ?? 'diamond';
        if ($stoneType === 'sapphire') {
            $stoneType = 'diamond';
        }

        $center = isset($data['centerStoneCarat'])
            ? (float) $data['centerStoneCarat']
            : (float) ($prev['centerStoneCarat'] ?? 1);
        $total = isset($data['totalCaratWeight'])
            ? (float) $data['totalCaratWeight']
            : max($center, (float) ($prev['totalCaratWeight'] ?? $center));

        $pieceHint = $session->piece_type ? "Piece: {$session->piece_type}. " : '';
        $feelingHint = $session->feeling ? "Feeling: {$session->feeling}. " : '';

        return [
            'metalType' => $metalType,
            'goldType' => $data['goldType'] ?? $prev['goldType'] ?? 'yellow',
            'goldKarat' => $data['goldKarat'] ?? $prev['goldKarat'] ?? '14K',
            'goldPlating' => 'none',
            'stoneType' => $stoneType,
            'diamondShape' => $data['diamondShape'] ?? $prev['diamondShape'] ?? 'Oval',
            'quality' => $data['quality'] ?? $prev['quality'] ?? 'premium',
            'centerStoneCarat' => $center,
            'sideStoneCarat' => 0,
            'totalCaratWeight' => $total,
            'ringDesign' => $pieceHint.$feelingHint.$prompt,
            'ringSize' => 6,
            'price' => 0,
            'commission' => 0,
            'category_id' => $session->category_id,
            'category_slug' => $session->category_slug,
            'product_type_slug' => $session->product_type_slug,
            'variantCount' => (int) ($data['variantCount'] ?? 3),
            'persistMode' => 'candidate',
        ];
    }

    private function serializeSession(DesignSession $session): array
    {
        return [
            'id' => $session->public_id ?: (string) $session->id,
            'status' => $session->status,
            'category_id' => $session->category_id,
            'category_slug' => $session->category_slug,
            'product_type_slug' => $session->product_type_slug,
            'title' => $session->title,
            'brief_prompt' => $session->brief_prompt,
            'piece_type' => $session->piece_type,
            'feeling' => $session->feeling,
            'selected_candidate_id' => $session->selected_candidate_id,
            'product_id' => $session->product_id,
            'meta' => $session->meta,
            'messages' => $session->relationLoaded('messages')
                ? $session->messages->map(fn (DesignMessage $m) => $this->serializeMessage($m))->values()
                : [],
            'candidates' => $session->relationLoaded('candidates')
                ? $session->candidates
                    ->filter(fn (DesignCandidate $c) => $c->status !== DesignCandidate::STATUS_DISCARDED)
                    ->map(fn (DesignCandidate $c) => $this->serializeCandidate($c))
                    ->values()
                : [],
            'created_at' => $session->created_at?->toIso8601String(),
            'updated_at' => $session->updated_at?->toIso8601String(),
        ];
    }

    private function serializeMessage(DesignMessage $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'payload' => $message->payload,
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }

    private function serializeCandidate(DesignCandidate $candidate): array
    {
        $letter = data_get($candidate->generation_meta, 'letter');
        $note = data_get($candidate->generation_meta, 'note');

        return [
            'id' => $candidate->id,
            'kind' => $candidate->kind,
            'label' => $candidate->label,
            'direction_key' => $candidate->direction_key,
            'letter' => $letter,
            'image_url' => $candidate->image_url,
            'status' => $candidate->status,
            'sort_order' => $candidate->sort_order,
            'prompt_used' => $candidate->prompt_used,
            'parent_candidate_id' => $candidate->parent_candidate_id,
            'note' => is_string($note) ? $note : null,
        ];
    }
}
