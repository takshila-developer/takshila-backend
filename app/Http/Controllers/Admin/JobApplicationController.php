<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\ImageUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class JobApplicationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = JobApplication::query()
                ->with('jobPosting:id,title,slug')
                ->latest('submitted_at');

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            if ($request->filled('job_posting_id')) {
                $query->where('job_posting_id', $request->input('job_posting_id'));
            }

            return DataTables::of($query)
                ->addColumn('applicant', function (JobApplication $application) {
                    $name = e($application->applicantName());
                    $url = route('admin.careers.applications.show', $application);

                    return '<a href="' . $url . '" class="text-primary fw-medium">' . $name . '</a>';
                })
                ->addColumn('job_title', fn (JobApplication $application) => e($application->jobPosting?->title ?? '—'))
                ->addColumn('status_badge', fn (JobApplication $application) => $this->statusBadge($application->status))
                ->addColumn('submitted_at', function (JobApplication $application) {
                    return $application->submitted_at
                        ? $application->submitted_at->format('M d, Y H:i')
                        : '—';
                })
                ->addColumn('action', function (JobApplication $application) {
                    return '<a href="' . route('admin.careers.applications.show', $application) . '" class="btn btn-sm btn-primary">Review</a>';
                })
                ->rawColumns(['applicant', 'status_badge', 'action'])
                ->make(true);
        }

        return view('admin.pages.careers.applications.index', [
            'jobs' => JobPosting::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function show(JobApplication $application): View
    {
        $application->load('jobPosting', 'reviewer');
        $imageUrlService = new ImageUrlService();
        $resumeUrl = $application->resume_path
            ? $imageUrlService->getDocumentUrl($application->resume_path)
            : null;
        $coverLetterUrl = $application->cover_letter_path
            ? $imageUrlService->getDocumentUrl($application->cover_letter_path)
            : null;

        return view('admin.pages.careers.applications.show', [
            'application' => $application,
            'resumeUrl' => $resumeUrl,
            'coverLetterUrl' => $coverLetterUrl,
            'canReview' => $this->canReview($application),
            'statusClass' => $this->statusClass($application->status),
        ]);
    }

    public function markUnderReview(JobApplication $application): RedirectResponse
    {
        if ($application->status !== JobApplication::STATUS_SUBMITTED) {
            return back()->with('error', 'Only submitted applications can be marked under review.');
        }

        $application->update(['status' => JobApplication::STATUS_UNDER_REVIEW]);

        return back()->with('success', 'Application marked as under review.');
    }

    public function shortlist(JobApplication $application): RedirectResponse
    {
        if (! $this->canReview($application)) {
            return back()->with('error', 'This application cannot be shortlisted in its current state.');
        }

        $application->update([
            'status' => JobApplication::STATUS_SHORTLISTED,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'rejection_reason' => null,
        ]);

        return back()->with('success', 'Application shortlisted.');
    }

    public function hire(JobApplication $application): RedirectResponse
    {
        if (! $this->canReview($application)) {
            return back()->with('error', 'This application cannot be marked as hired in its current state.');
        }

        $application->update([
            'status' => JobApplication::STATUS_HIRED,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'rejection_reason' => null,
        ]);

        return back()->with('success', 'Applicant marked as hired.');
    }

    public function reject(Request $request, JobApplication $application): RedirectResponse
    {
        if (! $this->canReview($application)) {
            return back()->with('error', 'This application cannot be rejected in its current state.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:2000',
        ]);

        $application->update([
            'status' => JobApplication::STATUS_REJECTED,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('success', 'Application rejected.');
    }

    public function updateNotes(Request $request, JobApplication $application): RedirectResponse
    {
        $request->validate([
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $application->update([
            'admin_notes' => $request->admin_notes,
        ]);

        return back()->with('success', 'Admin notes updated.');
    }

    private function canReview(JobApplication $application): bool
    {
        return in_array($application->status, JobApplication::REVIEWABLE_STATUSES, true);
    }

    private function statusBadge(string $status): string
    {
        $class = $this->statusClass($status);
        $label = str_replace('_', ' ', ucfirst($status));

        return '<span class="badge ' . $class . '">' . e($label) . '</span>';
    }

    private function statusClass(string $status): string
    {
        return match ($status) {
            JobApplication::STATUS_SUBMITTED => 'bg-info',
            JobApplication::STATUS_UNDER_REVIEW => 'bg-primary',
            JobApplication::STATUS_SHORTLISTED => 'bg-warning',
            JobApplication::STATUS_HIRED => 'bg-success',
            JobApplication::STATUS_REJECTED => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
