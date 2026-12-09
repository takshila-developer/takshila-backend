<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Design\Studio\StudioException;
use App\Services\Design\Studio\StudioPack;
use App\Services\Design\Studio\StudioSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Design Studio chat API: understand a message, make directions, make versions, choose.
 * The controller only parses requests and shapes responses; the work is in StudioSessionService.
 */
class StudioController extends Controller
{
    public function __construct(private readonly StudioSessionService $studio) {}

    public function pack(Request $request): JsonResponse
    {
        $pack = StudioPack::describe();
        $etag = '"'.sha1((string) json_encode($pack)).'"';
        // The pack only changes with a deploy: browsers keep it for a day and revalidate cheaply.
        $headers = ['Cache-Control' => 'private, max-age=86400', 'ETag' => $etag];
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return response()->json(null, 304, $headers);
        }

        return $this->ok($pack)->withHeaders($headers);
    }

    public function index(Request $request): JsonResponse
    {
        $limit = min(50, max(1, (int) $request->input('per_page', 30)));

        return $this->respond(fn () => ['sessions' => $this->studio->listFor(Auth::user(), $limit)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'remix' => ['required', 'array'],
            'remix.title' => ['nullable', 'string', 'max:120'],
            'remix.by' => ['nullable', 'string', 'max:80'],
            'remix.img' => ['required', 'string', 'max:2048'],
        ]);

        return $this->respond(fn () => $this->studio->createRemix(Auth::user(), $data['remix']), 201);
    }

    public function show(string $id): JsonResponse
    {
        return $this->respond(fn () => $this->studio->serialize($this->studio->find($id, (int) Auth::id())));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:'.StudioPack::NAME_MAX_LENGTH],
            'materials' => ['nullable', 'array'],
        ]);

        return $this->respond(fn () => $this->studio->update($this->studio->find($id, (int) Auth::id()), $data));
    }

    public function destroy(string $id): JsonResponse
    {
        return $this->respond(function () use ($id): array {
            $this->studio->remove($this->studio->find($id, (int) Auth::id()));

            return ['deleted' => true];
        });
    }

    public function understand(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['nullable', 'string', 'max:16'],
            'text' => ['nullable', 'string', 'max:'.StudioPack::BRIEF_MAX_LENGTH],
            'step' => ['nullable', 'string', 'in:describe,direct'],
            'answers' => ['nullable', 'array'],
            'skipped' => ['nullable', 'boolean'],
            'has_reference' => ['nullable', 'boolean'],
        ]);

        return $this->respond(fn () => $this->studio->understand(Auth::user(), $data));
    }

    public function directions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'string', 'max:16'],
            'tweak' => ['nullable', 'string', 'max:32'],
            'seed' => ['nullable', 'integer', 'min:0', 'max:99'],
            'label' => ['nullable', 'string', 'max:60'],
            'echo' => ['nullable', 'boolean'],
            'reference_image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:8192'],
        ]);

        return $this->respond(fn () => $this->studio->directions(
            Auth::user(),
            $data['session_id'],
            $data,
            $request->file('reference_image'),
        ), 200, fn (array $result) => ! empty($result['pending']) ? 202 : 200);
    }

    public function versions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'string', 'max:16'],
            'instruction' => ['nullable', 'string', 'max:'.StudioPack::BRIEF_MAX_LENGTH],
            'candidate_id' => ['nullable', 'integer'],
            'materials' => ['nullable', 'array'],
            'update_materials' => ['nullable', 'boolean'],
            'reference_image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:8192'],
        ]);

        return $this->respond(fn () => $this->studio->version(
            Auth::user(),
            $data['session_id'],
            $data,
            $request->file('reference_image'),
        ));
    }

    public function select(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'candidate_id' => ['required', 'integer'],
            'promote' => ['nullable', 'boolean'],
            'echo' => ['nullable', 'boolean'],
            'materials' => ['nullable', 'array'],
            'describe' => ['nullable', 'boolean'],
        ]);

        return $this->respond(fn () => $this->studio->select(
            Auth::user(),
            $id,
            (int) $data['candidate_id'],
            (bool) ($data['promote'] ?? false),
            (bool) ($data['echo'] ?? true),
            $data['materials'] ?? null,
            (bool) ($data['describe'] ?? false),
        ));
    }

    /**
     * Runs a studio action and turns its outcome into the uniform JSON envelope.
     *
     * @param  \Closure(): array<string, mixed>  $work
     * @param  (\Closure(array<string, mixed>): int)|null  $statusFor  a status that depends on the result (202 for queued work)
     */
    private function respond(\Closure $work, int $status = 200, ?\Closure $statusFor = null): JsonResponse
    {
        try {
            $result = $work();

            return $this->ok($result, $statusFor ? $statusFor($result) : $status);
        } catch (StudioException $e) {
            return response()->json(array_filter([
                'success' => false,
                'message' => $e->getMessage(),
                'code' => $e->errorCode,
            ], fn ($v) => $v !== null), $e->status);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Studio request failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong on our side. Nothing is lost, so please try again.',
            ], 500);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ok(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data], $status);
    }
}
