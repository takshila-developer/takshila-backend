<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ArtisanApplicationApprovedMail;
use App\Mail\ArtisanApplicationRejectedMail;
use App\Models\ArtisanApplication;
use App\Support\UserPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class ArtisanApplicationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = ArtisanApplication::query()
                ->with('user:id,name,email,phone,is_artisan')
                ->latest('created_at');

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            return DataTables::of($query)
                ->addColumn('applicant', function (ArtisanApplication $application) {
                    $name = e($application->user?->name ?? '—');
                    $url = route('admin.artisan-applications.show', $application);

                    return '<a href="' . $url . '" class="text-primary fw-medium">' . $name . '</a>';
                })
                ->addColumn('email', fn (ArtisanApplication $application) => e($application->user?->email ?? '—'))
                ->addColumn('phone', fn (ArtisanApplication $application) => e($application->user?->phone ?? '—'))
                ->addColumn('application_number', fn (ArtisanApplication $application) => e($application->application_number))
                ->addColumn('status_badge', function (ArtisanApplication $application) {
                    return $this->statusBadge($application->status);
                })
                ->addColumn('submitted_at', function (ArtisanApplication $application) {
                    return $application->submitted_at
                        ? $application->submitted_at->format('M d, Y H:i')
                        : '—';
                })
                ->addColumn('action', function (ArtisanApplication $application) {
                    return '<a href="' . route('admin.artisan-applications.show', $application) . '" class="btn btn-sm btn-primary">Review</a>';
                })
                ->rawColumns(['applicant', 'status_badge', 'action'])
                ->make(true);
        }

        return view('admin.pages.artisan-applications.index');
    }

    public function show(ArtisanApplication $artisanApplication): View
    {
        $artisanApplication->load('user');

        $formData = $artisanApplication->forApi()['form_data'] ?? [];
        $fieldLabels = $this->formFieldLabels();

        return view('admin.pages.artisan-applications.show', [
            'application' => $artisanApplication,
            'user' => $artisanApplication->user,
            'formData' => $formData,
            'fieldLabels' => $fieldLabels,
            'detailSections' => $this->detailSections(),
            'canReview' => $this->canReview($artisanApplication),
            'statusClass' => $this->statusClass($artisanApplication->status),
        ]);
    }

    public function markUnderReview(ArtisanApplication $artisanApplication): RedirectResponse
    {
        if ($artisanApplication->status !== ArtisanApplication::STATUS_SUBMITTED) {
            return back()->with('error', 'Only submitted applications can be marked under review.');
        }

        $artisanApplication->update([
            'status' => ArtisanApplication::STATUS_UNDER_REVIEW,
        ]);

        return back()->with('success', 'Application marked as under review.');
    }

    public function approve(ArtisanApplication $artisanApplication): RedirectResponse
    {
        if (! $this->canReview($artisanApplication)) {
            return back()->with('error', 'This application cannot be approved in its current state.');
        }

        DB::transaction(function () use ($artisanApplication) {
            $artisanApplication->update([
                'status' => ArtisanApplication::STATUS_APPROVED,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $user = $artisanApplication->user;

            if ($user) {
                $user->update([
                    'is_artisan' => true,
                    'artisan_approved_at' => now(),
                ]);

                $merchantRole = Role::findOrCreate(UserPermissions::MERCHANT_ROLE, UserPermissions::GUARD);

                if (! $user->hasRole(UserPermissions::MERCHANT_ROLE, UserPermissions::GUARD)) {
                    $user->assignRole($merchantRole);
                }

                UserPermissions::syncArtisanFlag($user->fresh());
            }
        });

        $artisanApplication->refresh()->load('user');
        $this->sendApprovedEmail($artisanApplication);
        app(\App\Services\PlatformNotificationDispatcher::class)
            ->artisanApplicationApproved($artisanApplication);

        return back()->with('success', 'Artisan application approved.');
    }

    public function reject(Request $request, ArtisanApplication $artisanApplication): RedirectResponse
    {
        if (! $this->canReview($artisanApplication)) {
            return back()->with('error', 'This application cannot be rejected in its current state.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:2000',
        ]);

        $artisanApplication->update([
            'status' => ArtisanApplication::STATUS_REJECTED,
            'reviewed_at' => now(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        $artisanApplication->load('user');
        $this->sendRejectedEmail($artisanApplication, $request->input('rejection_reason'));
        app(\App\Services\PlatformNotificationDispatcher::class)
            ->artisanApplicationRejected($artisanApplication, $request->input('rejection_reason'));

        return redirect()
            ->route('admin.artisan-applications.index')
            ->with('success', 'Artisan application rejected.');
    }

    public function updateNotes(Request $request, ArtisanApplication $artisanApplication): RedirectResponse
    {
        $request->validate([
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $artisanApplication->update([
            'admin_notes' => $request->input('admin_notes'),
        ]);

        return back()->with('success', 'Admin notes saved.');
    }

    private function canReview(ArtisanApplication $application): bool
    {
        return in_array($application->status, [
            ArtisanApplication::STATUS_SUBMITTED,
            ArtisanApplication::STATUS_UNDER_REVIEW,
        ], true);
    }

    private function statusBadge(string $status): string
    {
        $class = $this->statusClass($status);

        return '<span class="badge bg-' . $class . '">' . ucwords(str_replace('_', ' ', $status)) . '</span>';
    }

    private function statusClass(string $status): string
    {
        return match ($status) {
            ArtisanApplication::STATUS_APPROVED => 'success',
            ArtisanApplication::STATUS_REJECTED => 'danger',
            ArtisanApplication::STATUS_SUBMITTED => 'warning',
            ArtisanApplication::STATUS_UNDER_REVIEW => 'info',
            default => 'secondary',
        };
    }

    private function detailSections(): array
    {
        return [
            'Basic Information' => [
                'city',
                'country',
                'portfolio_instagram_handle',
            ],
            'Your Work' => [
                'domain_categories',
                'design_style_aesthetic',
                'materials_techniques',
            ],
            'Your Presence' => [
                'selling_platforms',
                'following_size',
                'price_range',
            ],
            'Co-fabrication Fit' => [
                'open_to_co_fabrication',
                'worked_with_artisans_before',
                'collaboration_meaning',
            ],
            'Other' => [
                'referral_source',
                'additional_notes',
                'terms_accepted',
                'terms_accepted_at',
            ],
        ];
    }

    private function formFieldLabels(): array
    {
        return [
            'city' => 'City',
            'country' => 'Country',
            'portfolio_instagram_handle' => 'Portfolio / Instagram',
            'domain_categories' => 'Design categories',
            'design_style_aesthetic' => 'Design style',
            'materials_techniques' => 'Materials & techniques',
            'portfolio_images' => 'Portfolio images',
            'selling_platforms' => 'Selling platforms',
            'following_size' => 'Monthly orders',
            'price_range' => 'Price range',
            'open_to_co_fabrication' => 'Open to co-fabrication',
            'worked_with_artisans_before' => 'Worked with artisans before',
            'collaboration_meaning' => 'Meaning of luxury',
            'referral_source' => 'Referral source',
            'additional_notes' => 'Additional notes',
            'terms_accepted' => 'Terms accepted',
            'terms_accepted_at' => 'Terms accepted at',
            'form_version' => 'Form version',
        ];
    }

    private function sendApprovedEmail(ArtisanApplication $application): void
    {
        $user = $application->user;

        if (! $user?->email) {
            return;
        }

        try {
            Mail::to($user->email)->send(new ArtisanApplicationApprovedMail(
                $application,
                $user,
                config('artisan_onboarding.portal_url', ''),
            ));
        } catch (\Throwable $e) {
            Log::error('Failed to send artisan application approved email', [
                'application_id' => $application->id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function sendRejectedEmail(ArtisanApplication $application, string $rejectionReason): void
    {
        $user = $application->user;

        if (! $user?->email) {
            return;
        }

        try {
            Mail::to($user->email)->send(new ArtisanApplicationRejectedMail(
                $application,
                $user,
                $rejectionReason,
            ));
        } catch (\Throwable $e) {
            Log::error('Failed to send artisan application rejected email', [
                'application_id' => $application->id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
