@extends('admin.layouts.app')

@push('styles')
    <style>
        @media (min-width: 992px) {
            .admin-notes-panel {
                position: sticky;
                top: 5.5rem;
                z-index: 10;
            }
        }
        .applicant-detail-label {
            color: #6c757d;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 0.15rem;
        }
        .applicant-detail-value {
            color: #212529;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }
        textarea.form-control.admin-notes-input,
        textarea.form-control.rejection-reason-input {
            color: #212529 !important;
            background-color: #fff !important;
            caret-color: #212529;
        }
        textarea.form-control.admin-notes-input::placeholder,
        textarea.form-control.rejection-reason-input::placeholder {
            color: #adb5bd;
        }
    </style>
@endpush

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-3 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="{{ route('admin.careers.applications.index') }}">Job Applications</a></li>
                        <li class="breadcrumb-item active">{{ $application->application_number }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold mb-0 text-dark">Review Application</h4>
            </div>
            <div class="col-auto">
                <a href="{{ route('admin.careers.applications.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="mdi mdi-arrow-left me-1"></i> Back to list
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if ($errors->has('rejection_reason'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $errors->first('rejection_reason') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if ($canReview)
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-body py-3">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                        <div>
                            <h6 class="text-dark mb-1">Review actions</h6>
                            <p class="text-muted small mb-0">Update the status of this job application.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($application->status === 'submitted')
                                <form method="POST" action="{{ route('admin.careers.applications.under-review', $application) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-info">
                                        <i class="mdi mdi-eye-outline me-1"></i> Mark under review
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.careers.applications.shortlist', $application) }}">
                                @csrf
                                <button type="submit" class="btn btn-warning">
                                    <i class="mdi mdi-star-outline me-1"></i> Shortlist
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.careers.applications.hire', $application) }}"
                                onsubmit="return confirm('Mark this applicant as hired?');">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="mdi mdi-check-circle-outline me-1"></i> Mark hired
                                </button>
                            </form>
                            <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#rejectModal">
                                <i class="mdi mdi-close-circle-outline me-1"></i> Reject
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @elseif ($application->status === 'hired')
            <div class="alert alert-success mb-4">
                <i class="mdi mdi-check-circle me-1"></i>
                This applicant was marked as hired
                @if ($application->reviewed_at)
                    on {{ $application->reviewed_at->format('M d, Y H:i') }}.
                @endif
            </div>
        @elseif ($application->status === 'rejected')
            <div class="alert alert-danger mb-4">
                <i class="mdi mdi-close-circle me-1"></i>
                This application was rejected
                @if ($application->reviewed_at)
                    on {{ $application->reviewed_at->format('M d, Y H:i') }}.
                @endif
                @if ($application->rejection_reason)
                    <div class="mt-2"><strong>Reason:</strong> {{ $application->rejection_reason }}</div>
                @endif
            </div>
        @elseif ($application->status === 'shortlisted')
            <div class="alert alert-warning mb-4">
                <i class="mdi mdi-star me-1"></i>
                This application is shortlisted
                @if ($application->reviewed_at)
                    as of {{ $application->reviewed_at->format('M d, Y H:i') }}.
                @endif
            </div>
        @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 text-dark">Applicant Details</h5>
                        <span class="badge {{ $statusClass }}">{{ str_replace('_', ' ', ucfirst($application->status)) }}</span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Name</p>
                                <p class="applicant-detail-value">{{ $application->applicantName() }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Email</p>
                                <p class="applicant-detail-value">
                                    <a href="mailto:{{ $application->email }}">{{ $application->email }}</a>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Phone</p>
                                <p class="applicant-detail-value">{{ $application->phone ?: '—' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Mobile</p>
                                <p class="applicant-detail-value">{{ $application->mobile ?: '—' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Current Location</p>
                                <p class="applicant-detail-value">{{ $application->current_location }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Experience</p>
                                <p class="applicant-detail-value">{{ $application->experience }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Current CTC</p>
                                <p class="applicant-detail-value">{{ $application->current_ctc }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Expected CTC</p>
                                <p class="applicant-detail-value">{{ $application->expected_ctc }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Notice Period</p>
                                <p class="applicant-detail-value">{{ $application->notice_period }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Application #</p>
                                <p class="applicant-detail-value">{{ $application->application_number }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Job</p>
                                <p class="applicant-detail-value">
                                    @if ($application->jobPosting)
                                        <a href="{{ route('admin.careers.jobs.show', $application->jobPosting->id) }}">
                                            {{ $application->jobPosting->title }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="applicant-detail-label">Submitted</p>
                                <p class="applicant-detail-value">{{ $application->submitted_at?->format('M d, Y H:i') ?? '—' }}</p>
                            </div>
                            <div class="col-12">
                                <p class="applicant-detail-label">Portfolio Links</p>
                                <p class="applicant-detail-value mb-0" style="white-space: pre-wrap;">{{ $application->portfolio_links ?: '—' }}</p>
                            </div>
                        </div>

                        <div class="mt-4 d-flex flex-wrap gap-2">
                            @if($resumeUrl)
                                <a href="{{ $resumeUrl }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-download me-1"></i> Download Resume
                                </a>
                            @endif
                            @if($coverLetterUrl)
                                <a href="{{ $coverLetterUrl }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                    <i class="mdi mdi-download me-1"></i> Download Cover Letter
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm admin-notes-panel">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 text-dark">Admin notes</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Internal notes for your team. Not visible to the applicant.</p>
                        <form method="POST" action="{{ route('admin.careers.applications.notes', $application) }}">
                            @csrf
                            <textarea
                                name="admin_notes"
                                rows="8"
                                class="form-control mb-3 admin-notes-input text-dark"
                                placeholder="Add review notes..."
                                style="color: #212529 !important; background-color: #fff !important;"
                            >{{ old('admin_notes', $application->admin_notes) }}</textarea>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="mdi mdi-content-save-outline me-1"></i> Save notes
                            </button>
                        </form>
                        @if($application->rejection_reason)
                            <div class="alert alert-danger mt-3 mb-0">
                                <strong>Rejection reason:</strong><br>{{ $application->rejection_reason }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form method="POST" action="{{ route('admin.careers.applications.reject', $application) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title text-dark" id="rejectModalLabel">Reject application</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <label for="rejection_reason" class="form-label text-dark">Rejection reason</label>
                    <textarea
                        id="rejection_reason"
                        name="rejection_reason"
                        rows="4"
                        class="form-control rejection-reason-input @error('rejection_reason') is-invalid @enderror"
                        required
                        placeholder="Explain why this application was not approved..."
                        style="color: #212529 !important; background-color: #fff !important;"
                    >{{ old('rejection_reason') }}</textarea>
                    @error('rejection_reason')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject application</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('script')
    @if ($errors->has('rejection_reason'))
        <script>
            $(function() {
                $('#rejectModal').modal('show');
            });
        </script>
    @endif
@endsection
