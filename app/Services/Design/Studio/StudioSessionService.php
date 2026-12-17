<?php

namespace App\Services\Design\Studio;

use App\Http\Controllers\ImageGenerationController;
use App\Jobs\GenerateStudioDirection;
use App\Models\Category;
use App\Models\DesignCandidate;
use App\Models\DesignMessage;
use App\Models\DesignSession;
use App\Models\Media;
use App\Models\Product;
use App\Models\User;
use App\Services\Ai\ProviderError;
use App\Support\UnverifiedDesignLimit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * One design, start to finish. The Session (Spec, transcript, directions, versions, materials)
 * lives in design_sessions and the services below are called with it and return into it:
 * understand a message, make three directions, make a new version, choose, name, finalize.
 */
class StudioSessionService
{
    public const STEP_DESCRIBE = 'describe';

    public const STEP_DIRECT = 'direct';

    public const STEP_REFINE = 'refine';

    public const STEP_FINALIZE = 'finalize';

    private const BUSY_TTL_SECONDS = 300;

    /** A queued round with images still pending after this long is closed as failed. */
    public const PENDING_STALE_SECONDS = 240;

    private const BRIEF_MAX_LENGTH = 1500;

    private const SKETCH_ONLY_BRIEF = 'Design this from my photo or sketch.';

    private const SKETCH_ONLY_EDIT = 'Match the attached photo or sketch';

    /** Set by work that hands the busy lock on to queued jobs (they release it when done). */
    private bool $keepBusy = false;

    public function __construct(
        private readonly StudioUnderstandService $understand,
        private readonly StudioDescriptionService $describer,
    ) {}

    // ------------------------------------------------------------------ sessions

    public function find(string $key, int $userId): DesignSession
    {
        $session = DesignSession::findOwnedForUser($key, $userId);
        if (! $session || $session->status === DesignSession::STATUS_ABANDONED) {
            throw new StudioException('That design could not be found.', 404);
        }

        return $session;
    }

    /**
     * Removes a design from the person's saved designs. The row is kept (status abandoned), so
     * products and orders made from it are untouched.
     */
    public function remove(DesignSession $session): void
    {
        $session->status = DesignSession::STATUS_ABANDONED;
        $session->save();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listFor(User $user, int $limit): array
    {
        $sessions = DesignSession::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', DesignSession::STATUS_ABANDONED)
            ->with(['candidates' => fn ($q) => $q->where('status', '!=', DesignCandidate::STATUS_DISCARDED)])
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();

        return $sessions->map(fn (DesignSession $session): array => $this->summarize($session))->values()->all();
    }

    /**
     * One row of the saved designs list. Every action returns it too, so the client can update its
     * list in place instead of fetching the whole list again.
     *
     * @return array<string, mixed>
     */
    public function summarize(DesignSession $session): array
    {
        $candidates = $session->candidates
            ->filter(fn (DesignCandidate $c) => $c->status !== DesignCandidate::STATUS_DISCARDED && $c->image_url);
        $selected = $session->selected_candidate_id
            ? $candidates->firstWhere('id', $session->selected_candidate_id)
            : null;
        $thumb = $selected?->image_url ?: $candidates->first()?->image_url;

        $title = $session->title ?: (trim((string) $session->brief_prompt) !== ''
            ? StudioPack::titleFromBrief((string) $session->brief_prompt)
            : 'Untitled design');

        return [
            'id' => $session->public_id ?: (string) $session->id,
            'title' => $title,
            'status' => $session->status,
            'status_label' => match ($session->status) {
                DesignSession::STATUS_DRAFT, DesignSession::STATUS_CHATTING => 'Draft',
                DesignSession::STATUS_DIRECTING => 'Directions ready',
                DesignSession::STATUS_REFINING => 'Refining',
                DesignSession::STATUS_SELECTED => $session->product_id ? 'Finalizing' : 'Selected',
                default => ucfirst((string) $session->status),
            },
            'image_url' => $thumb,
            'product_type_slug' => $session->product_type_slug,
            'category_slug' => $session->category_slug,
            'product_id' => $session->product_id,
            'updated_at' => $session->updated_at?->toIso8601String(),
            'created_at' => $session->created_at?->toIso8601String(),
        ];
    }

    /**
     * Opens a session on someone else's Community design: "You're customising Twig band by Priya Shah".
     *
     * @param  array{title?: ?string, by?: ?string, img?: ?string}  $remix
     * @return array<string, mixed>
     */
    public function createRemix(User $user, array $remix): array
    {
        $image = trim((string) ($remix['img'] ?? ''));
        if (! TrustedImageUrl::isTrusted($image)) {
            throw new StudioException('That design image can’t be used as a starting point.', 422);
        }

        $title = StudioPack::cleanName((string) ($remix['title'] ?? '')) ?: 'this design';
        $by = StudioPack::cleanName((string) ($remix['by'] ?? ''));

        $session = DB::transaction(function () use ($user, $title, $by, $image) {
            $session = $this->startSession($user, 'remix');
            $reading = StudioPack::parseWithRules($title);
            $spec = StudioPack::applyPatch([], ['spec' => array_intersect_key($reading['spec'], ['category' => 1])]);
            $this->saveSpec($session, $spec);

            $candidate = DesignCandidate::create([
                'design_session_id' => $session->id,
                'kind' => DesignCandidate::KIND_DIRECTION,
                'label' => mb_substr($title, 0, 64),
                'direction_key' => 'remix',
                'image_url' => $image,
                'status' => DesignCandidate::STATUS_SELECTED,
                'generation_meta' => [
                    'letter' => 'A',
                    'blurb' => 'Your starting point',
                    'tags' => StudioPack::tags($spec),
                    'materials' => StudioPack::materialsFromSpec($spec),
                    'round' => 0,
                    'origin' => 'remix',
                ],
                'sort_order' => 0,
            ]);

            $meta = $this->metaOf($session);
            $meta['remix'] = ['title' => $title, 'by' => $by !== '' ? $by : null];
            $meta['named'] = true;
            $session->title = $title;
            $session->selected_candidate_id = $candidate->id;
            $session->status = DesignSession::STATUS_REFINING;
            $session->meta = $meta;
            $session->save();

            $text = StudioCards::remixText($title, $by);
            $this->card($session, StudioCards::version('v1', 'Starting point', $image, $candidate->id, $text));

            return $session;
        });

        return $this->serialize($session->fresh());
    }

    /**
     * @param  array{title?: ?string, materials?: ?array<string, mixed>}  $changes
     * @return array<string, mixed>
     */
    public function update(DesignSession $session, array $changes): array
    {
        // Work running on this design may have saved since it was loaded; start from what is stored.
        $session->refresh();
        $meta = $this->metaOf($session);

        if (array_key_exists('title', $changes) && $changes['title'] !== null) {
            $title = StudioPack::cleanName((string) $changes['title']);
            if ($title !== '') {
                $session->title = $title;
                $meta['named'] = true;
            }
        }
        if (is_array($changes['materials'] ?? null)) {
            $meta['materials'] = StudioPack::sanitizeMaterials($changes['materials']);
        }

        $session->meta = $meta;
        $session->save();

        $fresh = $session->fresh(['candidates']);

        return $this->serialize($fresh, false) + ['summary' => $this->summarize($fresh)];
    }

    // ---------------------------------------------------------------- understand

    /**
     * Reads what the person wrote (one model call) or what they tapped (no model call unless
     * they typed under "Other…") into the Spec, and answers with the cards to show next.
     *
     * @param  array{session_id?: ?string, text?: ?string, step?: ?string, answers?: ?array<string, mixed>, skipped?: ?bool, has_reference?: ?bool}  $input
     * @return array<string, mixed>
     */
    public function understand(User $user, array $input): array
    {
        $step = ($input['step'] ?? self::STEP_DESCRIBE) === self::STEP_DIRECT ? self::STEP_DIRECT : self::STEP_DESCRIBE;
        $answers = is_array($input['answers'] ?? null) ? $input['answers'] : [];
        $skipped = (bool) ($input['skipped'] ?? false);
        $hasReference = (bool) ($input['has_reference'] ?? false);
        $text = trim((string) ($input['text'] ?? ''));

        $session = ! empty($input['session_id'])
            ? $this->find((string) $input['session_id'], $user->id)
            : null;

        if ($session !== null && ($answers !== [] || $skipped)) {
            return $this->answerQuestions($session, $answers);
        }

        $typed = $text !== '';
        if (! $typed && ! $hasReference) {
            throw new StudioException('Tell me what you’d like to make, or add a photo or sketch.', 422);
        }
        $text = $typed ? $text : self::SKETCH_ONLY_BRIEF;

        $session ??= $this->startSession($user);
        $spec = $this->specOf($session);

        $blocked = StudioContentPolicy::refusalFor($text) ?? StudioPack::notOffered($text);
        if ($blocked !== null) {
            $messages = [$this->say($session, DesignMessage::ROLE_USER, $text, [
                'kind' => $step === self::STEP_DIRECT ? 'feedback' : 'brief',
                'reference' => $hasReference,
            ])];
            $messages[] = $this->card($session, StudioCards::understand($spec, true, false, $blocked));

            return $this->understood($session, $messages, $spec, 'stay', new StudioReading(
                ['spec' => [], 'details_add' => [], 'details_remove' => []],
                $blocked,
                null,
                'policy',
            ));
        }

        $reading = $this->understand->read($text, $spec, $step, $this->contextFor($session));

        $messages = [$this->say($session, DesignMessage::ROLE_USER, $text, [
            'kind' => $step === self::STEP_DIRECT ? 'feedback' : 'brief',
            'reference' => $hasReference,
        ])];

        if ($reading->refusal !== null) {
            $messages[] = $this->card($session, StudioCards::understand($spec, true, false, $reading->refusal));

            return $this->understood($session, $messages, $spec, 'stay', $reading);
        }

        if ($reading->intent === 'question' && ! $hasReference) {
            // A question costs no image and changes nothing in the design. The pack's vetted answer wins.
            $messages[] = $this->card($session, StudioCards::answer(StudioPack::faqAnswer($text) ?? $reading->reply));
            $session->status = $session->status === DesignSession::STATUS_DRAFT ? DesignSession::STATUS_CHATTING : $session->status;
            $session->save();

            return $this->understood($session, $messages, $spec, 'stay', $reading);
        }

        if ($step === self::STEP_DIRECT && $reading->choose !== null) {
            $candidate = $this->latestDirection($session, $reading->choose);
            if ($candidate !== null) {
                return $this->understood($session, $messages, $spec, 'select', $reading, [
                    'key' => $reading->choose,
                    'candidate_id' => $candidate->id,
                ]);
            }
        }

        $spec = StudioPack::applyPatch($spec, $reading->patch);
        $this->saveSpec($session, $spec);
        if ($typed) {
            $this->appendBrief($session, $text);
        }
        if (! $this->metaOf($session)['named'] && trim((string) $session->title) === '') {
            $session->title = $typed ? StudioPack::titleFromBrief($text) : 'Photo or sketch design';
        }
        $session->status = $session->status === DesignSession::STATUS_DRAFT
            ? DesignSession::STATUS_CHATTING
            : $session->status;
        $session->save();

        if ($step === self::STEP_DIRECT) {
            return $this->understood($session, $messages, $spec, 'directions', $reading);
        }

        $vague = StudioPack::isVague($spec);
        $messages[] = $this->card($session, StudioCards::understand($spec, $vague, $hasReference, null, $reading->reply));
        if ($vague) {
            $messages[] = $this->card($session, StudioCards::questions(StudioPack::questions($spec)));
        }

        return $this->understood($session, $messages, $spec, $vague ? 'questions' : 'directions', $reading);
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function answerQuestions(DesignSession $session, array $answers): array
    {
        $read = StudioPack::readAnswers($answers);
        $spec = StudioPack::applyPatch($this->specOf($session), ['spec' => $read['choices']]);
        $source = 'rules';

        // Tapped answers need no model. Only words typed under "Other…" still need reading.
        if ($read['other'] !== []) {
            $words = [];
            foreach ($read['other'] as $field => $value) {
                $words[] = ucfirst($field).': '.$value.'.';
            }
            $text = implode(' ', $words);
            $blocked = StudioContentPolicy::refusalFor($text) ?? StudioPack::notOffered($text);
            if ($blocked !== null) {
                $messages = [];
                if ($read['echo'] !== []) {
                    $messages[] = $this->say($session, DesignMessage::ROLE_USER, implode(' · ', $read['echo']), ['kind' => 'answers']);
                }
                $messages[] = $this->card($session, StudioCards::understand($this->specOf($session), true, false, $blocked));

                return $this->understood($session, $messages, $this->specOf($session), 'stay', new StudioReading(
                    ['spec' => [], 'details_add' => [], 'details_remove' => []],
                    $blocked,
                    null,
                    'policy',
                ));
            }
            $reading = $this->understand->read($text, $spec, StudioUnderstandService::STEP_DESCRIBE);
            $spec = StudioPack::applyPatch($spec, $reading->patch);
            $this->appendBrief($session, $text);
            $source = $reading->source;
        }

        $this->saveSpec($session, $spec);
        $this->markQuestionsAnswered($session, $read['echo']);

        $messages = [];
        if ($read['echo'] !== []) {
            $messages[] = $this->say($session, DesignMessage::ROLE_USER, implode(' · ', $read['echo']), ['kind' => 'answers']);
        }

        return $this->understood($session, $messages, $spec, 'directions', new StudioReading(['spec' => [], 'details_add' => [], 'details_remove' => []], null, null, $source));
    }

    /**
     * @param  list<DesignMessage>  $messages
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>|null  $choose
     * @return array<string, mixed>
     */
    private function understood(DesignSession $session, array $messages, array $spec, string $next, StudioReading $reading, ?array $choose = null): array
    {
        $vague = StudioPack::isVague($spec);

        return [
            'session' => $this->serialize($session->fresh(), false),
            'summary' => $this->summarize($session->fresh(['candidates'])),
            'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
            'spec' => $this->jsonSpec($spec),
            'tags' => StudioPack::tags($spec),
            'vague' => $vague,
            'questions' => $vague ? StudioPack::questions($spec) : [],
            'next' => $next,
            'choose' => $choose,
            'materials_default' => StudioPack::materialsFromSpec($spec),
            'source' => $reading->source,
        ];
    }

    // ---------------------------------------------------------------- directions

    /**
     * Three directions from the Spec: Timeless, Modern, Signature. Earlier rounds stay in the
     * transcript and can still be chosen.
     *
     * @param  array{tweak?: ?string, seed?: ?int, label?: ?string, echo?: ?bool}  $input
     * @return array<string, mixed>
     */
    public function directions(User $user, string $sessionKey, array $input, ?UploadedFile $reference = null): array
    {
        $session = $this->find($sessionKey, $user->id);
        if (UnverifiedDesignLimit::blocksNewDesign($user, $session->candidates()->exists())) {
            throw new StudioException(UnverifiedDesignLimit::MESSAGE, 403, UnverifiedDesignLimit::CODE);
        }

        $tweak = isset($input['tweak']) && $input['tweak'] !== '' ? (string) $input['tweak'] : null;
        $seed = max(0, (int) ($input['seed'] ?? 0));
        $label = isset($input['label']) ? trim((string) $input['label']) : '';
        $echo = (bool) ($input['echo'] ?? true);
        $this->expireStaleRound($session);

        return $this->guarded($session, function () use ($session, $tweak, $seed, $label, $echo, $reference): array {
            $spec = StudioPack::withDefaults($this->specOf($session));
            $hint = null;

            if ($tweak !== null) {
                $tweaked = StudioPack::applyTweak($spec, $tweak);
                if ($tweaked === null) {
                    throw new StudioException('I don’t know that tweak.', 422);
                }
                $spec = $tweaked['spec'];
                $hint = $tweaked['hint'];
                $label = $tweaked['label'];
            } elseif ($seed > 0 && $label === '') {
                $label = 'Show 3 new directions';
            }

            $messages = [];
            if ($label !== '' && $echo) {
                $messages[] = $this->say($session, DesignMessage::ROLE_USER, $label, ['kind' => $tweak !== null ? 'tweak' : 'regenerate']);
            }

            $blocked = $this->generationRefusal($session, $label, $reference);
            if ($blocked !== null) {
                $messages[] = $this->card($session, StudioCards::understand($spec, true, $reference !== null, $blocked));

                return [
                    'session' => $this->serialize($session->fresh(), false),
                    'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
                    'candidates' => [],
                    'spec' => $this->jsonSpec($spec),
                    'materials_default' => StudioPack::materialsFromSpec($spec),
                ];
            }

            $this->saveSpec($session, $spec);
            $materials = StudioPack::materialsFromSpec($spec);
            $round = (int) ($this->metaOf($session)['round'] ?? 0) + 1;

            $payload = $this->basePayload($session, $spec, $materials);
            $payload['ringDesign'] = StudioPack::designDescription($spec, (string) $session->brief_prompt, null, $hint, $materials);
            $payload['variantCount'] = count(StudioPack::DIRECTIONS);
            // One plan steers each image and describes it, so the words match the picture. Without a
            // text model the pack plans concrete, different choices per direction.
            $plan = app(StudioDirectionPlanService::class)
                ->plan($spec, (string) $session->brief_prompt, $hint, $round, $reference !== null)
                ?? StudioPack::directionPlan($spec, $round, (string) ($session->public_id ?: $session->id));
            $payload['variantHints'] = array_map(
                fn (array $d, int $i) => $d['prompt']
                    .(isset($plan[$i]) ? ' Design: '.$plan[$i]['design'] : '')
                    .($round > 1 ? ' Offer a fresh interpretation that differs from earlier rounds.' : ''),
                StudioPack::DIRECTIONS,
                array_keys(StudioPack::DIRECTIONS),
            );
            $this->attachReference($reference, $payload);

            if ($this->asyncDirections()) {
                return $this->queueDirections($session, $payload, $plan, $spec, $materials, $round, $messages, [
                    'sessionId' => $session->public_id ?: (string) $session->id,
                    'tweak' => $tweak,
                    'seed' => $seed ?: null,
                    'label' => $label !== '' ? $label : null,
                ]);
            }

            try {
                $batch = app(ImageGenerationController::class)->generateCandidateVariants($payload);
            } catch (\Throwable $e) {
                throw $this->generationFailure($session, $e);
            }

            $created = [];
            foreach ($batch['variants'] as $variant) {
                $index = (int) ($variant['variant_index'] ?? -1);
                $direction = StudioPack::DIRECTIONS[$index] ?? null;
                if ($direction === null || empty($variant['image_path'])) {
                    continue;
                }
                $created[] = DesignCandidate::create([
                    'design_session_id' => $session->id,
                    'kind' => DesignCandidate::KIND_DIRECTION,
                    'label' => $direction['title'],
                    'direction_key' => $direction['key'],
                    'prompt_used' => $variant['prompt'] ?? $batch['prompt'],
                    'image_url' => $variant['image_path'],
                    'storage_path' => $variant['storage_path'] ?? null,
                    'status' => DesignCandidate::STATUS_ACTIVE,
                    'api_usage_id' => $variant['api_usage_id'] ?? null,
                    'generation_meta' => [
                        'ai_model_id' => $variant['ai_model_id'] ?? null,
                        'provider_code' => $variant['provider_code'] ?? null,
                        'model_name' => $variant['model_name'] ?? null,
                        'letter' => $direction['letter'],
                        'blurb' => $plan[$index]['description'] ?? StudioPack::blurb($direction, $spec),
                        'tags' => StudioPack::tags($spec),
                        'materials' => $materials,
                        'round' => $round,
                    ],
                    'sort_order' => $round * 10 + (int) $variant['variant_index'],
                ]);
            }

            if ($created === []) {
                throw $this->generationFailure($session, new \RuntimeException('No direction came back with an image.'));
            }

            // A rename may have landed while the images were made; keep it.
            $session->refresh();
            $meta = $this->metaOf($session);
            $meta['round'] = $round;
            $meta['last_generate_prompt'] = $batch['prompt'];
            $meta['generate_payload'] = array_intersect_key($payload, array_flip([
                'metalType', 'goldType', 'goldKarat', 'goldPlating', 'stoneType', 'diamondShape',
            ]));
            $session->meta = $meta;
            $session->status = DesignSession::STATUS_DIRECTING;
            $session->save();

            $cards = array_map(fn (DesignCandidate $c) => $this->serializeDirection($c), $created);
            $messages[] = $this->card($session, StudioCards::directions($round, $cards, $round > 1));

            return [
                'session' => $this->serialize($session->fresh(), false),
                'summary' => $this->summarize($session->fresh(['candidates'])),
                'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
                'candidates' => array_map(fn (DesignCandidate $c) => $this->serializeCandidate($c), $created),
                'spec' => $this->jsonSpec($spec),
                'materials_default' => $materials,
            ];
        });
    }

    // ------------------------------------------------------- queued directions

    private function asyncDirections(): bool
    {
        return (bool) config('services.studio.async_directions', false);
    }

    /**
     * Async directions: three pending candidates now, one queued job per image, and the client
     * polls GET /sessions/{id} and shows each image as it lands. The busy lock is held until the
     * last job of the round finishes (or the lock's TTL runs out).
     *
     * @param  array<string, mixed>  $payload
     * @param  list<array<string, mixed>>  $plan
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $materials
     * @param  list<DesignMessage>  $messages
     * @param  array<string, mixed>  $retry  what the client sends to try the round again
     * @return array<string, mixed>
     */
    private function queueDirections(DesignSession $session, array $payload, array $plan, array $spec, array $materials, int $round, array $messages, array $retry): array
    {
        try {
            $prepared = app(ImageGenerationController::class)->prepareCandidateVariants($payload);
        } catch (\Throwable $e) {
            throw $this->generationFailure($session, $e);
        }
        $key = 'studio-round:'.Str::uuid();
        Cache::put($key, ['user_id' => $session->user_id, 'variants' => $prepared['variants']], now()->addMinutes(20));

        $created = DB::transaction(function () use ($session, $prepared, $plan, $spec, $materials, $round, $payload, $retry): array {
            $created = [];
            foreach (StudioPack::DIRECTIONS as $index => $direction) {
                if (! isset($prepared['variants'][$index])) {
                    continue;
                }
                $created[$index] = DesignCandidate::create([
                    'design_session_id' => $session->id,
                    'kind' => DesignCandidate::KIND_DIRECTION,
                    'label' => $direction['title'],
                    'direction_key' => $direction['key'],
                    'prompt_used' => $prepared['variants'][$index]['prompt'],
                    'image_url' => null,
                    'status' => DesignCandidate::STATUS_PENDING,
                    'generation_meta' => [
                        'letter' => $direction['letter'],
                        'blurb' => $plan[$index]['description'] ?? StudioPack::blurb($direction, $spec),
                        'tags' => StudioPack::tags($spec),
                        'materials' => $materials,
                        'round' => $round,
                    ],
                    'sort_order' => $round * 10 + $index,
                ]);
            }

            $session->refresh();
            $meta = $this->metaOf($session);
            $meta['round'] = $round;
            $meta['last_generate_prompt'] = $prepared['prompt'];
            $meta['generate_payload'] = array_intersect_key($payload, array_flip([
                'metalType', 'goldType', 'goldKarat', 'goldPlating', 'stoneType', 'diamondShape',
            ]));
            $meta['pending_round'] = ['round' => $round, 'started_at' => now()->toIso8601String(), 'retry' => $retry];
            $session->meta = $meta;
            $session->save();

            return $created;
        });

        try {
            foreach ($created as $index => $candidate) {
                GenerateStudioDirection::dispatch($candidate->id, $key, $index)
                    ->onConnection((string) config('services.studio.queue_connection', 'studio'))
                    ->onQueue((string) config('services.studio.queue', 'studio'));
            }
        } catch (\Throwable $e) {
            foreach ($created as $candidate) {
                $candidate->update(['status' => DesignCandidate::STATUS_FAILED]);
            }
            $meta = $this->metaOf($session->refresh());
            unset($meta['pending_round']);
            $session->meta = $meta;
            $session->save();

            throw $this->generationFailure($session, $e);
        }

        $this->keepBusy = true;

        return [
            'session' => $this->serialize($session->fresh(), false),
            'summary' => $this->summarize($session->fresh(['candidates'])),
            'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
            'candidates' => array_map(fn (DesignCandidate $c) => $this->serializeCandidate($c), array_values($created)),
            'pending' => true,
            'round' => $round,
            'spec' => $this->jsonSpec($spec),
            'materials_default' => $materials,
        ];
    }

    /**
     * Makes one queued direction image (GenerateStudioDirection). Provider errors that a retry
     * cannot fix (no credit, refused, safety) fail the candidate at once; others are thrown so the
     * queue tries once more.
     */
    public function runQueuedDirection(int $candidateId, string $key, int $index): void
    {
        $candidate = DesignCandidate::query()->find($candidateId);
        if (! $candidate || $candidate->status !== DesignCandidate::STATUS_PENDING) {
            return;
        }
        $job = Cache::get($key);
        $variant = is_array($job) ? ($job['variants'][$index] ?? null) : null;
        if (! is_array($variant)) {
            $this->failQueuedDirection($candidate, 'The image job expired.');

            return;
        }
        if (! empty($job['user_id'])) {
            Auth::onceUsingId((int) $job['user_id']);
        }

        try {
            $result = app(ImageGenerationController::class)->generateCandidateImage($variant);
        } catch (ProviderError $e) {
            if ($e->retryable()) {
                throw $e;
            }
            $this->failQueuedDirection($candidate, $e->getMessage());

            return;
        }

        $meta = is_array($candidate->generation_meta) ? $candidate->generation_meta : [];
        $candidate->fill([
            'image_url' => $result['image_path'],
            'storage_path' => $result['storage_path'] ?? null,
            'status' => DesignCandidate::STATUS_ACTIVE,
            'api_usage_id' => $result['api_usage_id'] ?? null,
            'generation_meta' => array_merge($meta, [
                'ai_model_id' => $result['ai_model_id'] ?? null,
                'provider_code' => $result['provider_code'] ?? null,
                'model_name' => $result['model_name'] ?? null,
                'latency_ms' => $result['latency_ms'] ?? null,
            ]),
        ])->save();

        $this->finishQueuedRound($candidate->design_session_id, (int) ($meta['round'] ?? 0));
    }

    public function failQueuedDirection(DesignCandidate $candidate, string $error): void
    {
        Log::warning('Studio queued direction failed', ['candidate_id' => $candidate->id, 'error' => $error]);
        $meta = is_array($candidate->generation_meta) ? $candidate->generation_meta : [];
        $meta['error'] = mb_substr($error, 0, 300);
        $candidate->status = DesignCandidate::STATUS_FAILED;
        $candidate->generation_meta = $meta;
        $candidate->save();

        $this->finishQueuedRound($candidate->design_session_id, (int) ($meta['round'] ?? 0));
    }

    /**
     * When no image of the round is still pending: the directions card (or a failure card with
     * Try again) goes into the transcript once, and the design is free for the next request.
     */
    private function finishQueuedRound(int $sessionId, int $round): void
    {
        $finished = DB::transaction(function () use ($sessionId, $round): bool {
            $session = DesignSession::query()->whereKey($sessionId)->lockForUpdate()->first();
            if (! $session) {
                return false;
            }
            $meta = $this->metaOf($session);
            if ((int) data_get($meta, 'pending_round.round') !== $round) {
                return false;
            }
            $roundCandidates = $session->candidates()
                ->where('kind', DesignCandidate::KIND_DIRECTION)
                ->whereBetween('sort_order', [$round * 10, $round * 10 + 9])
                ->orderBy('sort_order')
                ->get();
            if ($roundCandidates->contains(fn (DesignCandidate $c) => $c->status === DesignCandidate::STATUS_PENDING)) {
                return false;
            }

            $retry = data_get($meta, 'pending_round.retry', []);
            unset($meta['pending_round']);
            $session->meta = $meta;
            $ready = $roundCandidates->filter(fn (DesignCandidate $c) => $c->status === DesignCandidate::STATUS_ACTIVE && $c->image_url)->values();
            if ($ready->isNotEmpty()) {
                $session->status = DesignSession::STATUS_DIRECTING;
                $session->save();
                $cards = $ready->map(fn (DesignCandidate $c) => $this->serializeDirection($c))->all();
                $this->card($session, StudioCards::directions($round, $cards, $round > 1));
            } else {
                $session->save();
                $this->card($session, [
                    'type' => 'generating',
                    'status' => 'failed',
                    'text' => 'I couldn’t render that just now. Nothing is lost, so please try again.',
                    'error' => 'I couldn’t render that just now. Nothing is lost, so please try again.',
                    'retry' => $retry,
                ]);
            }

            return true;
        });

        if ($finished) {
            Cache::forget('studio:busy:'.$sessionId);
        }
    }

    /** A round whose jobs never ran (no worker, crash) is closed, so the design is not stuck. */
    private function expireStaleRound(DesignSession $session): void
    {
        $pending = data_get($this->metaOf($session), 'pending_round');
        if (! is_array($pending) || ! isset($pending['started_at'])) {
            return;
        }
        if (now()->diffInSeconds(\Illuminate\Support\Carbon::parse($pending['started_at']), true) < self::PENDING_STALE_SECONDS) {
            return;
        }
        $session->candidates()
            ->where('status', DesignCandidate::STATUS_PENDING)
            ->update(['status' => DesignCandidate::STATUS_FAILED]);
        $this->finishQueuedRound($session->id, (int) $pending['round']);
        $session->refresh();
    }

    // ------------------------------------------------------------------ versions

    /**
     * A new version of the one on show: only the change is applied, everything else is kept.
     *
     * @param  array{instruction?: ?string, candidate_id?: ?int, materials?: ?array<string, mixed>, update_materials?: ?bool}  $input
     * @return array<string, mixed>
     */
    public function version(User $user, string $sessionKey, array $input, ?UploadedFile $reference = null): array
    {
        $session = $this->find($sessionKey, $user->id);
        $updateMaterials = (bool) ($input['update_materials'] ?? false);
        $instruction = trim((string) ($input['instruction'] ?? ''));
        if ($instruction === '' && ! $updateMaterials) {
            if ($reference === null) {
                throw new StudioException('Tell me what you’d like to change.', 422);
            }
            $instruction = self::SKETCH_ONLY_EDIT;
        }

        $base = $this->baseCandidate($session, isset($input['candidate_id']) ? (int) $input['candidate_id'] : null);
        if ($base === null) {
            throw new StudioException('Choose a direction before asking for changes.', 422);
        }

        return $this->guarded($session, function () use ($session, $base, $input, $instruction, $updateMaterials, $reference): array {
            $oldSpec = $this->specOf($session);
            $spec = $oldSpec;
            $renderedWith = data_get($base->generation_meta, 'materials');
            $baseMaterials = is_array($renderedWith) ? $renderedWith : StudioPack::materialsFromSpec($oldSpec);
            $piece = mb_strtolower((string) (($oldSpec['category'] ?? null) ?: ($session->product_type_slug ?: 'piece')));
            $editOnly = $updateMaterials;
            $messages = [];

            if ($updateMaterials) {
                $materials = array_merge($baseMaterials, StudioPack::sanitizeMaterials((array) ($input['materials'] ?? [])));
                [$instruction, $note] = StudioPack::materialsEdit($baseMaterials, $materials, $piece);
            } else {
                $blocked = StudioContentPolicy::refusalFor($instruction, $reference?->getClientOriginalName())
                    ?? StudioPack::notOffered($instruction);
                if ($blocked !== null) {
                    $messages[] = $this->say($session, DesignMessage::ROLE_USER, $instruction, ['kind' => 'edit', 'reference' => $reference !== null]);
                    $messages[] = $this->card($session, StudioCards::understand($oldSpec, true, $reference !== null, $blocked));

                    return [
                        'session' => $this->serialize($session->fresh(), false),
                        'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
                        'version' => null,
                        'spec' => $this->jsonSpec($oldSpec),
                        'source' => 'policy',
                    ];
                }

                $reading = $this->understand->read($instruction, $oldSpec, StudioUnderstandService::STEP_REFINE, $this->contextFor($session, true));
                $messages[] = $this->say($session, DesignMessage::ROLE_USER, $instruction, ['kind' => 'edit', 'reference' => $reference !== null]);

                if ($reading->refusal !== null) {
                    $messages[] = $this->card($session, StudioCards::understand($oldSpec, true, false, $reading->refusal));

                    return [
                        'session' => $this->serialize($session->fresh(), false),
                        'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
                        'version' => null,
                        'spec' => $this->jsonSpec($oldSpec),
                        'source' => $reading->source,
                    ];
                }

                if ($reading->intent === 'question' && $reference === null) {
                    $messages[] = $this->card($session, StudioCards::answer(StudioPack::faqAnswer($instruction) ?? $reading->reply));

                    return [
                        'session' => $this->serialize($session->fresh(), false),
                        'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
                        'version' => null,
                        'spec' => $this->jsonSpec($oldSpec),
                        'source' => $reading->source,
                    ];
                }

                $pointed = $reading->target !== null ? $this->baseCandidate($session, $reading->target) : null;
                if ($pointed !== null && $reading->revert && $reference === null) {
                    // "Undo that" / "go back to the gold one": show that version again, no new image.
                    return $this->revertTo($session, $pointed, $messages, $oldSpec, $reading->source);
                }
                if ($pointed !== null) {
                    // "Like the first one but thinner": the change is made on the version they named.
                    $base = $pointed;
                    $renderedWith = data_get($base->generation_meta, 'materials');
                    $baseMaterials = is_array($renderedWith) ? $renderedWith : StudioPack::materialsFromSpec($oldSpec);
                }

                if ($reading->intent === 'view' && $reference === null) {
                    // The same piece from another angle: only the camera moves, so the design template is left out.
                    $materials = $baseMaterials;
                    [$instruction, $note] = StudioPack::viewEdit(StudioPack::viewAsked($instruction), $piece);
                    $editOnly = true;
                } else {
                    $spec = StudioPack::applyPatch($oldSpec, $reading->patch);
                    $this->saveSpec($session, $spec);

                    // Only what the instruction changed moves in the materials; everything else stays as rendered.
                    $materials = $baseMaterials;
                    $before = StudioPack::materialsFromSpec($oldSpec);
                    foreach (StudioPack::materialsFromSpec($spec) as $key => $value) {
                        if (($before[$key] ?? null) !== $value) {
                            $materials[$key] = $value;
                        }
                    }
                    $note = StudioPack::noteFromInstruction($instruction);
                }
            }

            $payload = $this->basePayload($session, $spec, $materials);
            $payload['ringDesign'] = StudioPack::designDescription($spec, (string) $session->brief_prompt, null, null, $materials);
            $payload['editPrompt'] = $instruction;
            $payload['editOnly'] = $editOnly;
            $payload['referenceImageUrl'] = $base->image_url;
            $payload['variantCount'] = 1;
            $this->attachReference($reference, $payload);

            try {
                $batch = app(ImageGenerationController::class)->generateCandidateRefinement($payload);
            } catch (\Throwable $e) {
                throw $this->generationFailure($session, $e);
            }

            $variant = $batch['variants'][0] ?? null;
            if (! $variant || empty($variant['image_path'])) {
                throw $this->generationFailure($session, new \RuntimeException('The edit came back without an image.'));
            }

            $sameChain = $session->candidates()
                ->where('kind', DesignCandidate::KIND_VERSION)
                ->where('direction_key', $base->direction_key)
                ->count();
            $label = 'v'.($sameChain + 2);

            $candidate = DesignCandidate::create([
                'design_session_id' => $session->id,
                'parent_candidate_id' => $base->id,
                'kind' => DesignCandidate::KIND_VERSION,
                'label' => $label,
                'direction_key' => $base->direction_key,
                'prompt_used' => $variant['prompt'] ?? $batch['prompt'],
                'image_url' => $variant['image_path'],
                'storage_path' => $variant['storage_path'] ?? null,
                'status' => DesignCandidate::STATUS_SELECTED,
                'generation_meta' => [
                    'ai_model_id' => $variant['ai_model_id'] ?? null,
                    'provider_code' => $variant['provider_code'] ?? null,
                    'model_name' => $variant['model_name'] ?? null,
                    'edit_prompt' => $instruction,
                    'note' => $note,
                    'materials' => $materials,
                    'tags' => StudioPack::tags($spec),
                ],
                'sort_order' => $session->candidates()->where('kind', DesignCandidate::KIND_VERSION)->count() + 1,
            ]);

            $session->candidates()
                ->where('id', '!=', $candidate->id)
                ->where('status', DesignCandidate::STATUS_SELECTED)
                ->update(['status' => DesignCandidate::STATUS_ACTIVE]);
            $session->selected_candidate_id = $candidate->id;
            $session->status = DesignSession::STATUS_REFINING;
            $session->save();

            $messages[] = $this->card($session, StudioCards::version(
                $label,
                $note,
                $candidate->image_url,
                $candidate->id,
                StudioCards::editedText($label, $note),
            ));

            return [
                'session' => $this->serialize($session->fresh(), false),
                'summary' => $this->summarize($session->fresh(['candidates'])),
                'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
                'version' => $this->serializeCandidate($candidate),
                'spec' => $this->jsonSpec($spec),
                'materials' => $materials,
                'materials_default' => StudioPack::materialsFromSpec($spec),
            ];
        });
    }

    /**
     * Shows an earlier version again as the one on show, without making a new image.
     *
     * @param  list<DesignMessage>  $messages
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    private function revertTo(DesignSession $session, DesignCandidate $target, array $messages, array $spec, string $source): array
    {
        $session->candidates()
            ->where('id', '!=', $target->id)
            ->where('status', DesignCandidate::STATUS_SELECTED)
            ->update(['status' => DesignCandidate::STATUS_ACTIVE]);
        $target->status = DesignCandidate::STATUS_SELECTED;
        $target->save();
        $session->selected_candidate_id = $target->id;
        $session->status = DesignSession::STATUS_REFINING;
        $session->save();

        $label = $target->kind === DesignCandidate::KIND_DIRECTION ? 'v1' : (string) $target->label;
        $note = $target->kind === DesignCandidate::KIND_DIRECTION
            ? $target->label.' direction'
            : (string) (data_get($target->generation_meta, 'note') ?: 'Earlier version');
        $messages[] = $this->card($session, StudioCards::version($label, $note, $target->image_url, $target->id, StudioCards::revertedText($label)));
        $materials = data_get($target->generation_meta, 'materials');

        return [
            'session' => $this->serialize($session->fresh(), false),
            'summary' => $this->summarize($session->fresh(['candidates'])),
            'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
            'version' => $this->serializeCandidate($target),
            'reverted' => true,
            'spec' => $this->jsonSpec($spec),
            'materials' => is_array($materials) ? $materials : StudioPack::materialsFromSpec($spec),
            'materials_default' => StudioPack::materialsFromSpec($spec),
            'source' => $source,
        ];
    }

    /**
     * The last few turns and the design on show, for reading a follow-up ("like the first one").
     *
     * @return array{turns: list<array{role: string, text: string}>, on_show: array<string, mixed>|null, versions?: list<array<string, mixed>>}
     */
    private function contextFor(DesignSession $session, bool $withVersions = false): array
    {
        $turns = [];
        foreach ($session->messages()->latest('id')->limit(8)->get()->reverse() as $message) {
            $text = $message->role === DesignMessage::ROLE_USER
                ? trim((string) $message->content)
                : trim((string) data_get($message->payload, 'card.text', $message->content));
            if ($text !== '') {
                $turns[] = ['role' => $message->role === DesignMessage::ROLE_USER ? 'customer' : 'studio', 'text' => $text];
            }
        }

        $describe = function (DesignCandidate $c): array {
            $materials = data_get($c->generation_meta, 'materials');
            $words = is_array($materials) ? StudioPack::materialWords($materials) : [];

            return array_filter([
                'id' => $c->id,
                'label' => $c->kind === DesignCandidate::KIND_DIRECTION ? 'v1 ('.$c->label.')' : $c->label,
                'direction' => $c->direction_key,
                'change' => data_get($c->generation_meta, 'note'),
                'materials' => implode(', ', array_filter($words)),
            ], fn ($v) => $v !== null && $v !== '');
        };

        $candidates = $session->candidates()
            ->whereNotNull('image_url')
            ->whereNotIn('status', [DesignCandidate::STATUS_DISCARDED, DesignCandidate::STATUS_PENDING, DesignCandidate::STATUS_FAILED])
            ->orderBy('id')
            ->get();
        $onShow = $session->selected_candidate_id ? $candidates->firstWhere('id', $session->selected_candidate_id) : null;

        $context = ['turns' => array_slice($turns, -4), 'on_show' => $onShow ? $describe($onShow) : null];
        if ($withVersions) {
            $context['versions'] = $candidates->map($describe)->values()->all();
        }

        return $context;
    }

    // -------------------------------------------------------------------- select

    /**
     * Chooses a direction as v1, or, with $promote, locks the version on show as the piece to
     * buy (that is when a Product is created). $materials are the panel's materials; $describe
     * writes the product description for them when it is not written yet.
     *
     * @param  array<string, mixed>|null  $materials
     * @return array<string, mixed>
     */
    public function select(
        User $user,
        string $sessionKey,
        int $candidateId,
        bool $promote,
        bool $echo = true,
        ?array $materials = null,
        bool $describe = false,
    ): array {
        $session = $this->find($sessionKey, $user->id);
        $candidate = DesignCandidate::query()
            ->where('design_session_id', $session->id)
            ->whereKey($candidateId)
            ->first();
        if (! $candidate || ! $candidate->image_url) {
            throw new StudioException('That version could not be found.', 404);
        }

        $previous = $session->selected_candidate_id
            ? DesignCandidate::query()->where('design_session_id', $session->id)->find($session->selected_candidate_id)
            : null;

        $session->candidates()
            ->where('status', DesignCandidate::STATUS_SELECTED)
            ->update(['status' => DesignCandidate::STATUS_ACTIVE]);
        $candidate->status = DesignCandidate::STATUS_SELECTED;
        $candidate->save();

        $session->selected_candidate_id = $candidate->id;
        $messages = [];
        $product = null;
        $description = null;

        if ($promote) {
            if ($materials !== null) {
                $meta = $this->metaOf($session);
                $meta['materials'] = StudioPack::sanitizeMaterials($materials);
                $session->meta = $meta;
            }
            $description = $this->descriptionFor($session, $candidate, $describe);
            try {
                $product = $this->promoteCandidateToProduct($session, $candidate, $user, $description);
            } catch (\Throwable $e) {
                Log::error('Studio promote failed', ['session_id' => $session->id, 'candidate_id' => $candidate->id, 'error' => $e->getMessage()]);

                throw new StudioException('I couldn’t save that design. Please try again.', 500);
            }
            $session->status = DesignSession::STATUS_SELECTED;
            $session->save();

            if (! $this->hasCard($session, 'materials')) {
                $messages[] = $this->card($session, StudioCards::materials());
            }
        } else {
            $session->status = DesignSession::STATUS_REFINING;
            $session->save();

            $isDirection = $candidate->kind === DesignCandidate::KIND_DIRECTION;

            if ($isDirection && $previous?->id !== $candidate->id) {
                if ($echo) {
                    $messages[] = $this->say($session, DesignMessage::ROLE_USER, "Let’s go with ‘{$candidate->label}’.", ['kind' => 'choice']);
                }
                $title = (string) $candidate->label;
                $announced = $session->messages()->get()->contains(
                    fn (DesignMessage $m) => data_get($m->payload, 'card.type') === 'version'
                        && data_get($m->payload, 'card.candidate_id') === $candidate->id,
                );
                $messages[] = $this->card($session, StudioCards::version(
                    'v1',
                    $title.' direction',
                    $candidate->image_url,
                    $candidate->id,
                    $announced ? StudioCards::switchedText($title) : StudioCards::chosenText($title),
                ));
                if ($previous === null) {
                    $seed = (string) ($session->public_id ?? $session->id);
                    $messages[] = $this->card($session, StudioCards::name(StudioPack::names($this->specOf($session), $seed)));
                }
            }
        }

        return [
            'session' => $this->serialize($session->fresh(), false),
            'summary' => $this->summarize($session->fresh(['candidates'])),
            'messages' => array_map(fn (DesignMessage $m) => $this->serializeMessage($m), $messages),
            'candidate' => $this->serializeCandidate($candidate),
            'product_id' => $product?->id ?? $session->product_id,
            'image_url' => $candidate->image_url,
            'description' => $description,
        ];
    }

    // ------------------------------------------------------------------ internals

    private function startSession(User $user, string $origin = 'ai'): DesignSession
    {
        if (UnverifiedDesignLimit::blocksNewDesign($user, false)) {
            throw new StudioException(UnverifiedDesignLimit::MESSAGE, 403, UnverifiedDesignLimit::CODE);
        }

        return DesignSession::create([
            'user_id' => $user->id,
            'status' => DesignSession::STATUS_DRAFT,
            'category_id' => Category::defaultRingId(),
            'category_slug' => 'jewellery',
            'meta' => ['origin' => $origin, 'spec' => [], 'named' => false],
        ]);
    }

    /**
     * The brief, the latest things the person wrote, and an upload name. Checked again
     * immediately before /directions so a stored brief cannot reach the image model.
     */
    private function generationRefusal(DesignSession $session, string $label, ?UploadedFile $reference): ?string
    {
        $written = $session->messages()
            ->where('role', DesignMessage::ROLE_USER)
            ->latest('id')
            ->limit(8)
            ->pluck('content')
            ->all();

        return StudioContentPolicy::refusalFor(
            (string) $session->brief_prompt,
            $label,
            $reference?->getClientOriginalName(),
            ...$written,
        );
    }

    /**
     * One generation at a time per design, so a double tap can never pay for two renders.
     */
    private function guarded(DesignSession $session, \Closure $work): mixed
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }

        $key = 'studio:busy:'.$session->id;
        if (! Cache::add($key, 1, self::BUSY_TTL_SECONDS)) {
            throw new StudioException('Your last request is still being made. Give it a moment.', 409, 'STUDIO_BUSY');
        }

        $this->keepBusy = false;
        try {
            return $work();
        } finally {
            if (! $this->keepBusy) {
                Cache::forget($key);
            }
            $this->keepBusy = false;
        }
    }

    private function generationFailure(DesignSession $session, \Throwable $e): StudioException
    {
        Log::error('Studio generation failed', ['session_id' => $session->id, 'error' => $e->getMessage()]);

        $declined = (bool) preg_match('/safety|policy|moderation|blocked|not allowed/i', $e->getMessage());

        return new StudioException(
            $declined
                ? 'The image model declined that request. Try describing the piece a little differently.'
                : 'I couldn’t render that just now. Nothing is lost, so please try again.',
            $declined ? 422 : 502,
            'STUDIO_GENERATION_FAILED',
        );
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $materials
     * @return array<string, mixed>
     */
    private function basePayload(DesignSession $session, array $spec, array $materials): array
    {
        return array_merge(StudioPack::payloadFromMaterials($materials), [
            'sideStoneCarat' => 0,
            'ringSize' => 6,
            'price' => 0,
            'commission' => 0,
            'category_id' => $session->category_id,
            'category_slug' => $session->category_slug,
            'product_type_slug' => $session->product_type_slug ?: strtolower((string) ($spec['category'] ?? 'ring')),
            'persistMode' => 'candidate',
            'design_session_id' => $session->id,
        ]);
    }

    /**
     * Attaches a customer photo or sketch to the generation payload. The bytes stay on the
     * request only; they are not written to the session.
     *
     * @param  array<string, mixed>  $payload
     */
    private function attachReference(?UploadedFile $file, array &$payload): void
    {
        if ($file === null || ! $file->isValid()) {
            return;
        }
        $bytes = $file->get();
        if (! is_string($bytes) || $bytes === '') {
            return;
        }
        $mime = $file->getMimeType() ?: 'image/jpeg';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            $mime = 'image/jpeg';
        }
        $payload['_sketch_image_base64'] = base64_encode($bytes);
        $payload['_sketch_image_mime'] = $mime;
    }

    private function baseCandidate(DesignSession $session, ?int $candidateId): ?DesignCandidate
    {
        $query = DesignCandidate::query()->where('design_session_id', $session->id)->whereNotNull('image_url');

        if ($candidateId) {
            $found = (clone $query)->whereKey($candidateId)->first();
            if ($found) {
                return $found;
            }
        }
        if ($session->selected_candidate_id) {
            $found = (clone $query)->whereKey($session->selected_candidate_id)->first();
            if ($found) {
                return $found;
            }
        }

        return null;
    }

    private function latestDirection(DesignSession $session, string $key): ?DesignCandidate
    {
        return $session->candidates()
            ->where('kind', DesignCandidate::KIND_DIRECTION)
            ->where('direction_key', $key)
            ->where('status', '!=', DesignCandidate::STATUS_DISCARDED)
            ->whereNotNull('image_url')
            ->orderByDesc('id')
            ->first();
    }

    // --------------------------------------------------------------- persistence

    /**
     * @return array<string, mixed>
     */
    private function metaOf(DesignSession $session): array
    {
        $meta = is_array($session->meta) ? $session->meta : [];
        $meta['named'] = (bool) ($meta['named'] ?? false);

        return $meta;
    }

    /**
     * @return array<string, mixed>
     */
    private function specOf(DesignSession $session): array
    {
        $meta = is_array($session->meta) ? $session->meta : [];

        return is_array($meta['spec'] ?? null) ? $meta['spec'] : [];
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function saveSpec(DesignSession $session, array $spec): void
    {
        $meta = $this->metaOf($session);
        $meta['spec'] = $spec;
        $session->meta = $meta;
        $session->piece_type = $spec['category'] ?? $session->piece_type;
        $session->feeling = $spec['style'] ?? $session->feeling;

        if (! empty($spec['category'])) {
            $category = Category::resolveFromPayload(['product_type_slug' => strtolower($spec['category'])], false);
            if ($category) {
                $session->category_id = $category->id;
                $session->product_type_slug = $category->slug;
            }
        }
        $session->save();
    }

    private function appendBrief(DesignSession $session, string $text): void
    {
        $brief = trim((string) $session->brief_prompt);
        $brief = $brief === '' ? $text : $brief."\n".$text;
        if (mb_strlen($brief) > self::BRIEF_MAX_LENGTH) {
            $brief = mb_substr($brief, -self::BRIEF_MAX_LENGTH);
        }
        $session->brief_prompt = $brief;
        $session->save();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function say(DesignSession $session, string $role, string $content, array $payload = []): DesignMessage
    {
        return DesignMessage::create([
            'design_session_id' => $session->id,
            'role' => $role,
            'content' => $content,
            'payload' => $payload === [] ? null : $payload,
        ]);
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function card(DesignSession $session, array $card): DesignMessage
    {
        return $this->say($session, DesignMessage::ROLE_ASSISTANT, (string) ($card['text'] ?? ''), ['card' => $card]);
    }

    private function hasCard(DesignSession $session, string $type): bool
    {
        return $session->messages()->get()->contains(
            fn (DesignMessage $m) => data_get($m->payload, 'card.type') === $type,
        );
    }

    /**
     * Locks the questions card once answered or skipped, so a reload shows it as it was left.
     *
     * @param  list<string>  $echo
     */
    private function markQuestionsAnswered(DesignSession $session, array $echo): void
    {
        $message = $session->messages()->get()->last(
            fn (DesignMessage $m) => data_get($m->payload, 'card.type') === 'questions' && data_get($m->payload, 'card.answered') === null,
        );
        if (! $message) {
            return;
        }
        $payload = is_array($message->payload) ? $message->payload : [];
        $payload['card']['answered'] = ['picks' => $echo, 'skipped' => $echo === []];
        $message->payload = $payload;
        $message->save();
    }

    private function promoteCandidateToProduct(DesignSession $session, DesignCandidate $candidate, User $user, ?string $description): Product
    {
        return DB::transaction(function () use ($session, $candidate, $user, $description): Product {
            $meta = $this->metaOf($session);
            $generatePayload = is_array($meta['generate_payload'] ?? null) ? $meta['generate_payload'] : [];
            $name = $meta['named'] ? (string) $session->title : '';

            $productMeta = array_merge($generatePayload, [
                'ringDesign' => $session->brief_prompt,
                'design_session_id' => $session->id,
                'design_candidate_id' => $candidate->id,
                'direction_key' => $candidate->direction_key,
                'prompt' => $candidate->prompt_used,
            ]);
            if ($description !== null) {
                $productMeta['description'] = $description;
            }

            $product = $session->product_id
                ? Product::query()->whereKey($session->product_id)->where('user_id', $user->id)->first()
                : null;

            if ($product) {
                $product->meta_data = json_encode($productMeta);
                $product->category_id = $session->category_id ?? $product->category_id;
                if ($name !== '') {
                    $product->name = $name;
                }
                $product->save();
            } else {
                $product = Product::create([
                    'name' => $name,
                    'user_id' => $user->id,
                    'category_id' => $session->category_id ?? Category::defaultRingId(),
                    'meta_data' => json_encode($productMeta),
                    'price' => 0,
                    'fabrication_type' => Product::FABRICATION_CO_FABRICATED,
                    'is_community_uploaded' => false,
                ]);
                $session->product_id = $product->id;
            }

            $product->syncMediaCollection(Media::COLLECTION_PRODUCT, [
                'image_1' => ['url' => $candidate->image_url, 'type' => 'image'],
            ]);

            $session->selected_candidate_id = $candidate->id;
            $session->status = DesignSession::STATUS_SELECTED;
            $session->save();

            return $product;
        });
    }

    /**
     * The product description of the locked version in the materials it will be made in. It is
     * written once (one text-model call) and reused until the version or materials change.
     */
    private function descriptionFor(DesignSession $session, DesignCandidate $candidate, bool $write): ?string
    {
        $meta = $this->metaOf($session);
        $spec = $this->specOf($session);
        $rendered = data_get($candidate->generation_meta, 'materials');
        $materials = array_merge(
            is_array($rendered) ? $rendered : StudioPack::materialsFromSpec($spec),
            is_array($meta['materials'] ?? null) ? $meta['materials'] : [],
        );
        $key = sha1((string) json_encode([$candidate->id, StudioPack::materialWords($materials), $spec]));

        $saved = is_array($meta['description'] ?? null) ? $meta['description'] : [];
        $current = ($saved['key'] ?? null) === $key && is_string($saved['text'] ?? null) ? $saved['text'] : null;
        // A description from the rules fallback is written again, in case the model is back.
        if (! $write || ($current !== null && ($saved['source'] ?? null) === 'model')) {
            return $current;
        }

        [$directionKey, $changes] = $this->lineageOf($session, $candidate);
        $written = $this->describer->write($spec, $materials, $this->writtenByPerson($session), $directionKey, $changes);

        $meta['description'] = ['text' => $written['text'], 'source' => $written['source'], 'key' => $key];
        $session->meta = $meta;

        return $written['text'];
    }

    /**
     * The direction a version comes from, and what each version on the way to it changed.
     *
     * @return array{0: ?string, 1: list<string>}
     */
    private function lineageOf(DesignSession $session, DesignCandidate $candidate): array
    {
        $byId = $session->candidates()->get()->keyBy('id');
        $changes = [];
        $cursor = $candidate;
        for ($i = 0; $i < 50 && $cursor !== null && $cursor->kind === DesignCandidate::KIND_VERSION; $i++) {
            $note = trim((string) data_get($cursor->generation_meta, 'note'));
            if ($note !== '' && $note !== self::SKETCH_ONLY_EDIT) {
                array_unshift($changes, $note);
            }
            $cursor = $byId->get($cursor->parent_candidate_id);
        }

        return [$cursor?->direction_key, $changes];
    }

    /**
     * Everything the person wrote, oldest first. Taps that carry no design (choosing a direction,
     * asking for new ones), sketch-only placeholders and refused messages are left out.
     *
     * @return list<array{kind: ?string, text: string}>
     */
    private function writtenByPerson(DesignSession $session): array
    {
        $messages = $session->messages()->get()->values();
        $written = [];
        foreach ($messages as $i => $message) {
            $kind = data_get($message->payload, 'kind');
            $text = trim((string) $message->content);
            if (
                $message->role !== DesignMessage::ROLE_USER
                || $text === ''
                || in_array($kind, ['choice', 'regenerate'], true)
                || in_array($text, [self::SKETCH_ONLY_BRIEF, self::SKETCH_ONLY_EDIT], true)
                || data_get($messages->get($i + 1)?->payload, 'card.refused') !== null
            ) {
                continue;
            }
            $written[] = ['kind' => is_string($kind) ? $kind : null, 'text' => $text];
        }

        return $written;
    }

    // ------------------------------------------------------------- serialization

    /**
     * @return array<string, mixed>
     */
    public function serialize(DesignSession $session, bool $withTranscript = true): array
    {
        $session->loadMissing('candidates');
        if ($withTranscript) {
            $session->loadMissing('messages');
        }
        $meta = $this->metaOf($session);
        $spec = $this->specOf($session);

        $data = [
            'id' => $session->public_id ?: (string) $session->id,
            'origin' => (string) ($meta['origin'] ?? 'ai'),
            'remix' => $meta['remix'] ?? null,
            'status' => $session->status,
            'step' => $this->stepOf($session),
            'title' => $session->title,
            'named' => (bool) $meta['named'],
            'spec' => $this->jsonSpec($spec),
            'tags' => StudioPack::tags($spec),
            'materials' => $meta['materials'] ?? null,
            'materials_default' => StudioPack::materialsFromSpec($spec),
            'piece_type' => $session->piece_type,
            'feeling' => $session->feeling,
            'category_slug' => $session->category_slug,
            'product_type_slug' => $session->product_type_slug,
            'selected_candidate_id' => $session->selected_candidate_id,
            'product_id' => $session->product_id,
            'description' => is_string(data_get($meta, 'description.text')) ? $meta['description']['text'] : null,
            'round' => (int) ($meta['round'] ?? 0),
            'pending' => $this->pendingRoundOf($meta),
            'created_at' => $session->created_at?->toIso8601String(),
            'updated_at' => $session->updated_at?->toIso8601String(),
        ];

        if ($withTranscript) {
            $data['messages'] = $session->messages->map(fn (DesignMessage $m) => $this->serializeMessage($m))->values()->all();
            $data['candidates'] = $session->candidates
                ->filter(fn (DesignCandidate $c) => ! in_array($c->status, [DesignCandidate::STATUS_DISCARDED, DesignCandidate::STATUS_FAILED], true))
                ->map(fn (DesignCandidate $c) => $this->serializeCandidate($c))
                ->values()
                ->all();
        }

        return $data;
    }

    /**
     * The queued round still being made, or null. A round older than PENDING_STALE_SECONDS is not
     * reported (its jobs never ran); the next /directions closes it.
     *
     * @param  array<string, mixed>  $meta
     * @return array{round: int, started_at: ?string}|null
     */
    private function pendingRoundOf(array $meta): ?array
    {
        $pending = $meta['pending_round'] ?? null;
        if (! is_array($pending) || ! isset($pending['round'])) {
            return null;
        }
        $started = isset($pending['started_at']) ? \Illuminate\Support\Carbon::parse($pending['started_at']) : null;
        if ($started !== null && $started->lt(now()->subSeconds(self::PENDING_STALE_SECONDS))) {
            return null;
        }

        return ['round' => (int) $pending['round'], 'started_at' => $pending['started_at'] ?? null];
    }

    /**
     * An empty Spec must reach the client as {} (an object), not [] (a list).
     *
     * @param  array<string, mixed>  $spec
     */
    private function jsonSpec(array $spec): array|\stdClass
    {
        return $spec === [] ? new \stdClass : $spec;
    }

    private function stepOf(DesignSession $session): string
    {
        if ($session->product_id || $session->status === DesignSession::STATUS_SELECTED) {
            return self::STEP_FINALIZE;
        }
        if ($session->status === DesignSession::STATUS_REFINING) {
            return self::STEP_REFINE;
        }
        if ($session->candidates->contains(fn (DesignCandidate $c) => $c->kind === DesignCandidate::KIND_DIRECTION)) {
            return self::STEP_DIRECT;
        }

        return self::STEP_DESCRIBE;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeMessage(DesignMessage $message): array
    {
        $payload = is_array($message->payload) ? $message->payload : [];
        $card = is_array($payload['card'] ?? null) ? $payload['card'] : null;

        return [
            'id' => $message->id,
            'role' => $message->role,
            'text' => $card === null ? $message->content : null,
            'card' => $card,
            'kind' => $payload['kind'] ?? null,
            'reference' => (bool) ($payload['reference'] ?? false),
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCandidate(DesignCandidate $candidate): array
    {
        $meta = is_array($candidate->generation_meta) ? $candidate->generation_meta : [];
        $status = $candidate->status;
        if ($status === DesignCandidate::STATUS_PENDING
            && $candidate->created_at !== null
            && $candidate->created_at->lt(now()->subSeconds(self::PENDING_STALE_SECONDS))) {
            $status = DesignCandidate::STATUS_FAILED;
        }

        return [
            'id' => $candidate->id,
            'kind' => $candidate->kind,
            'label' => $candidate->label,
            'direction_key' => $candidate->direction_key,
            'letter' => $meta['letter'] ?? null,
            'image_url' => $candidate->image_url,
            'status' => $status,
            'sort_order' => $candidate->sort_order,
            'parent_candidate_id' => $candidate->parent_candidate_id,
            'note' => is_string($meta['note'] ?? null) ? $meta['note'] : null,
            'blurb' => is_string($meta['blurb'] ?? null) ? $meta['blurb'] : null,
            'tags' => is_array($meta['tags'] ?? null) ? $meta['tags'] : [],
            'round' => isset($meta['round']) ? (int) $meta['round'] : null,
            'materials' => is_array($meta['materials'] ?? null) ? $meta['materials'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDirection(DesignCandidate $candidate): array
    {
        $c = $this->serializeCandidate($candidate);

        return [
            'id' => $c['id'],
            'key' => $c['direction_key'],
            'letter' => $c['letter'],
            'name' => $c['label'],
            'image_url' => $c['image_url'],
            'blurb' => $c['blurb'],
            'tags' => $c['tags'],
        ];
    }
}
