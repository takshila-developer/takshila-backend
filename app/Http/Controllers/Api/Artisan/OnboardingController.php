<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanApplication;
use App\Models\User;
use App\Services\ImageUrlService;
use App\Services\S3StorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OnboardingController extends Controller
{
    public function status(): JsonResponse
    {
        $user = Auth::user();
        $application = $this->latestActiveApplication($user);

        return response()->json([
            'success' => true,
            'data' => [
                'is_artisan' => (bool) $user->is_artisan,
                'artisan_approved_at' => $user->artisan_approved_at?->toIso8601String(),
                'has_application' => $application !== null,
                'application_status' => $application?->status,
                'current_step' => $application?->current_step ?? 0,
                'can_edit' => $application?->isEditable() ?? true,
                'artisan_portal_url' => $this->artisanPortalUrl(),
            ],
        ]);
    }

    public function show(): JsonResponse
    {
        $user = Auth::user();

        if ($user->is_artisan) {
            $approvedApplication = ArtisanApplication::query()
                ->where('user_id', $user->id)
                ->where('status', ArtisanApplication::STATUS_APPROVED)
                ->latest('reviewed_at')
                ->latest('id')
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $this->userSummary($user),
                    'application' => $approvedApplication?->forApi(),
                    'is_artisan' => true,
                    'artisan_portal_url' => $this->artisanPortalUrl(),
                ],
            ]);
        }

        $application = $this->getOrCreateDraft($user);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $this->userSummary($user),
                'application' => $application->forApi(),
                'is_artisan' => false,
                'artisan_portal_url' => $this->artisanPortalUrl(),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->is_artisan) {
            return response()->json([
                'success' => false,
                'message' => 'You are already an approved artisan.',
            ], 400);
        }

        $request->validate([
            'current_step' => 'sometimes|integer|min:0|max:20',
            'form_data' => 'sometimes|array',
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
        ]);

        $application = $this->getOrCreateDraft($user);

        if (! $application->isEditable()) {
            return response()->json([
                'success' => false,
                'message' => 'This application can no longer be edited.',
            ], 403);
        }

        $user = $this->syncUserProfile($user, $request->only(['name', 'phone']));

        $mergedFormData = array_merge(
            $application->form_data ?? $this->defaultFormData(),
            $request->input('form_data', [])
        );

        $application->update([
            'current_step' => $request->input('current_step', $application->current_step),
            'form_data' => $mergedFormData,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application saved.',
            'data' => [
                'user' => $this->userSummary($user),
                'application' => $application->fresh()->forApi(),
            ],
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->is_artisan) {
            return response()->json([
                'success' => false,
                'message' => 'You are already an approved artisan.',
            ], 400);
        }

        $request->validate([
            'form_data' => 'sometimes|array',
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
        ]);

        $application = $this->getOrCreateDraft($user);

        if (! $application->isEditable()) {
            return response()->json([
                'success' => false,
                'message' => 'This application has already been submitted.',
            ], 403);
        }

        $user = $this->syncUserProfile($user, $request->only(['name', 'phone']));

        if ($request->has('form_data')) {
            $application->form_data = array_merge(
                $application->form_data ?? $this->defaultFormData(),
                $request->input('form_data', [])
            );
        }

        $formData = $application->form_data ?? [];

        if (empty($formData['terms_accepted'])) {
            return response()->json([
                'success' => false,
                'message' => 'You must accept the terms before submitting.',
            ], 422);
        }

        $minPortfolio = (int) config('artisan_onboarding.min_portfolio_images', 3);
        $portfolioCount = count($formData['portfolio_images'] ?? []);
        if ($portfolioCount < $minPortfolio) {
            return response()->json([
                'success' => false,
                'message' => "Please upload at least {$minPortfolio} portfolio images.",
            ], 422);
        }

        $formData['terms_accepted_at'] = now()->toIso8601String();
        $application->form_data = $formData;
        $application->status = ArtisanApplication::STATUS_SUBMITTED;
        $application->submitted_at = now();
        $application->current_step = max($application->current_step, 4);
        $application->save();

        return response()->json([
            'success' => true,
            'message' => 'Application submitted successfully. We will review it shortly.',
            'data' => [
                'user' => $this->userSummary($user->fresh()),
                'application' => $application->fresh()->forApi(),
            ],
        ], 201);
    }

    public function uploadPortfolio(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->is_artisan) {
            return response()->json([
                'success' => false,
                'message' => 'You are already an approved artisan.',
            ], 400);
        }

        $request->validate([
            'images' => 'required|array|min:1',
            'images.*' => 'file|mimes:jpeg,png,jpg|max:' . config('artisan_onboarding.max_portfolio_image_kb', 2048),
        ], [
            'images.*.max' => 'Each image cannot exceed 2MB.',
        ]);

        $application = $this->getOrCreateDraft($user);

        if (! $application->isEditable()) {
            return response()->json([
                'success' => false,
                'message' => 'This application can no longer be edited.',
            ], 403);
        }

        $formData = $application->form_data ?? $this->defaultFormData();
        $existing = $formData['portfolio_images'] ?? [];
        $maxImages = (int) config('artisan_onboarding.max_portfolio_images', 5);
        $incomingFiles = $request->file('images', []);
        $remaining = $maxImages - count($existing);

        if ($remaining <= 0) {
            return response()->json([
                'success' => false,
                'message' => "You can upload at most {$maxImages} portfolio images.",
            ], 422);
        }

        if (count($incomingFiles) > $remaining) {
            return response()->json([
                'success' => false,
                'message' => "You can only add {$remaining} more image(s). Maximum is {$maxImages}.",
            ], 422);
        }

        $s3Service = new S3StorageService();
        $uploaded = [];

        foreach ($incomingFiles as $file) {
            if (count($existing) + count($uploaded) >= $maxImages) {
                break;
            }

            try {
                $fileName = 'artisan-applications/' . $user->id . '/portfolio_'
                    . uniqid() . '_' . time() . '.' . $file->getClientOriginalExtension();
                $result = $s3Service->storeFile($fileName, file_get_contents($file), 'public');

                if (! ($result['success'] ?? false)) {
                    Log::error('Artisan portfolio upload failed', [
                        'user_id' => $user->id,
                        'error' => $result['error'] ?? 'unknown',
                    ]);
                    continue;
                }

                $uploaded[] = [
                    'path' => $result['path'],
                    'sort' => count($existing) + count($uploaded),
                    'original_name' => $file->getClientOriginalName(),
                ];
            } catch (\Exception $e) {
                Log::error('Artisan portfolio storage exception', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($uploaded === []) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload portfolio images.',
            ], 500);
        }

        $formData['portfolio_images'] = array_merge($existing, $uploaded);
        $application->update(['form_data' => $formData]);

        $imageUrlService = app(ImageUrlService::class);
        $uploadedWithUrls = array_map(function ($entry) use ($imageUrlService) {
            $entry['url'] = $imageUrlService->getImageUrl($entry['path']);

            return $entry;
        }, $uploaded);

        return response()->json([
            'success' => true,
            'message' => 'Portfolio images uploaded.',
            'data' => [
                'uploaded' => $uploadedWithUrls,
                'portfolio_images' => $application->fresh()->forApi()['form_data']['portfolio_images'] ?? [],
            ],
        ]);
    }

    private function syncUserProfile(User $user, array $fields): User
    {
        $updates = [];

        if (array_key_exists('name', $fields)) {
            $name = trim((string) $fields['name']);
            if ($name !== '') {
                $updates['name'] = $name;
            }
        }

        if (array_key_exists('phone', $fields)) {
            $phone = trim((string) $fields['phone']);
            $updates['phone'] = $phone === '' ? null : $phone;
        }

        if ($updates !== []) {
            $user->update($updates);
            $user->refresh();
        }

        return $user;
    }

    private function artisanPortalUrl(): string
    {
        return (string) config('artisan_onboarding.portal_url', '');
    }

    private function userSummary(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];
    }

    private function latestActiveApplication(User $user): ?ArtisanApplication
    {
        return ArtisanApplication::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ArtisanApplication::ACTIVE_STATUSES)
            ->latest()
            ->first();
    }

    private function getOrCreateDraft(User $user): ArtisanApplication
    {
        $active = $this->latestActiveApplication($user);

        if ($active) {
            return $active;
        }

        return ArtisanApplication::create([
            'user_id' => $user->id,
            'application_number' => ArtisanApplication::generateApplicationNumber(),
            'status' => ArtisanApplication::STATUS_DRAFT,
            'current_step' => 0,
            'form_data' => $this->defaultFormData(),
        ]);
    }

    private function defaultFormData(): array
    {
        return [
            'form_version' => config('artisan_onboarding.form_version', '2026-06-19'),
            'city' => '',
            'country' => '',
            'portfolio_instagram_handle' => '',
            'domain_categories' => [],
            'design_style_aesthetic' => '',
            'materials_techniques' => '',
            'portfolio_images' => [],
            'selling_platforms' => [],
            'following_size' => '',
            'price_range' => '',
            'open_to_co_fabrication' => '',
            'worked_with_artisans_before' => '',
            'collaboration_meaning' => '',
            'referral_source' => '',
            'additional_notes' => '',
            'terms_accepted' => false,
        ];
    }
}
