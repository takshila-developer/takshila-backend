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
        .portfolio-thumb {
            display: block;
            position: relative;
            overflow: hidden;
            border-radius: 0.25rem;
        }
        .portfolio-thumb img {
            display: block;
            width: 100%;
            height: 160px;
            object-fit: cover;
            border: 1px solid #dee2e6;
            border-radius: 0.25rem;
        }
        .portfolio-thumb-badge {
            position: absolute;
            left: 8px;
            bottom: 8px;
            font-size: 11px;
            padding: 4px 8px;
            background: rgba(33, 37, 41, 0.85);
            color: #fff;
        }
    </style>
@endpush

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-3 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="{{ route('admin.artisan-applications.index') }}">Artisan Applications</a></li>
                        <li class="breadcrumb-item active">{{ $application->application_number }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold mb-0 text-dark">Review Application</h4>
            </div>
            <div class="col-auto">
                <a href="{{ route('admin.artisan-applications.index') }}" class="btn btn-outline-secondary btn-sm">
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

        {{-- Actions --}}
        @if ($canReview)
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-body py-3">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                        <div>
                            <h6 class="text-dark mb-1">Review actions</h6>
                            <p class="text-muted small mb-0">Approve or reject this artisan application.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($application->status === 'submitted')
                                <form method="POST" action="{{ route('admin.artisan-applications.under-review', $application) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-info">
                                        <i class="mdi mdi-eye-outline me-1"></i> Mark under review
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.artisan-applications.approve', $application) }}"
                                onsubmit="return confirm('Approve this artisan application?');">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="mdi mdi-check-circle-outline me-1"></i> Approve
                                </button>
                            </form>
                            <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#rejectModal">
                                <i class="mdi mdi-close-circle-outline me-1"></i> Reject
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @elseif ($application->status === 'approved')
            <div class="alert alert-success mb-4">
                <i class="mdi mdi-check-circle me-1"></i>
                This application was approved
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
                    <div class="mt-2 mb-0"><strong>Reason:</strong> {{ $application->rejection_reason }}</div>
                @endif
            </div>
        @endif

        {{-- Summary --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-uppercase small mb-2">Applicant</p>
                        @if ($user)
                            <h5 class="text-dark mb-2">
                                <a href="{{ route('admin.users.show', $user) }}" class="text-dark text-decoration-none">
                                    {{ $user->name }}
                                </a>
                            </h5>
                            <p class="mb-1 text-dark small">
                                <i class="mdi mdi-email-outline me-1 text-muted"></i>{{ $user->email }}
                            </p>
                            <p class="mb-0 text-dark small">
                                <i class="mdi mdi-phone-outline me-1 text-muted"></i>{{ $user->phone ?: '—' }}
                            </p>
                        @else
                            <p class="text-muted mb-0">User record not found.</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-uppercase small mb-2">Application</p>
                        <p class="mb-2 text-dark"><span class="text-muted">ID:</span> {{ $application->application_number }}</p>
                        <p class="mb-2 text-dark">
                            <span class="text-muted">Status:</span>
                            <span class="badge bg-{{ $statusClass }}">{{ ucwords(str_replace('_', ' ', $application->status)) }}</span>
                        </p>
                        <p class="mb-0 text-dark small">
                            <span class="text-muted">Progress:</span> Step {{ $application->current_step + 1 }} of 5
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-uppercase small mb-2">Timeline</p>
                        <p class="mb-2 text-dark small">
                            <span class="text-muted">Submitted:</span>
                            {{ $application->submitted_at ? $application->submitted_at->format('M d, Y H:i') : '—' }}
                        </p>
                        <p class="mb-2 text-dark small">
                            <span class="text-muted">Reviewed:</span>
                            {{ $application->reviewed_at ? $application->reviewed_at->format('M d, Y H:i') : '—' }}
                        </p>
                        <p class="mb-0 text-dark small">
                            <span class="text-muted">Artisan account:</span>
                            @if ($user?->is_artisan)
                                <span class="badge bg-success">Yes</span>
                            @else
                                <span class="badge bg-secondary">No</span>
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                @foreach ($detailSections as $sectionTitle => $fields)
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0 text-dark">{{ $sectionTitle }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                @foreach ($fields as $key)
                                    @php
                                        $value = $formData[$key] ?? null;
                                        $label = $fieldLabels[$key] ?? ucwords(str_replace('_', ' ', $key));
                                    @endphp
                                    <div class="col-md-6 {{ in_array($key, ['design_style_aesthetic', 'materials_techniques', 'collaboration_meaning', 'additional_notes'], true) ? 'col-12' : '' }}">
                                        <p class="text-muted text-uppercase small mb-1">{{ $label }}</p>
                                        @if (is_array($value))
                                            @if ($value === [])
                                                <p class="mb-0 text-dark">—</p>
                                            @else
                                                <div class="d-flex flex-wrap gap-2">
                                                    @foreach ($value as $item)
                                                        <span class="badge bg-light text-dark border">{{ is_scalar($item) ? $item : json_encode($item) }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @elseif (is_bool($value))
                                            <p class="mb-0 text-dark fw-medium">{{ $value ? 'Yes' : 'No' }}</p>
                                        @else
                                            <p class="mb-0 text-dark" style="white-space: pre-wrap;">{{ $value !== '' && $value !== null ? $value : '—' }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                @if (!empty($formData['portfolio_images']) && is_array($formData['portfolio_images']))
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="mb-0 text-dark">Portfolio</h5>
                            <span class="badge bg-light text-dark border">{{ count($formData['portfolio_images']) }} image(s)</span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach ($formData['portfolio_images'] as $index => $image)
                                    @php $url = $image['url'] ?? null; @endphp
                                    @if ($url)
                                        <div class="col-6 col-md-4 col-lg-3 mb-3">
                                            <a href="{{ $url }}" target="_blank" rel="noopener" class="portfolio-thumb">
                                                <img src="{{ $url }}" alt="Portfolio {{ $index + 1 }}">
                                                <span class="badge portfolio-thumb-badge">#{{ $index + 1 }}</span>
                                            </a>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if (!empty($formData['form_version']))
                    <p class="text-muted small">Form version: {{ $formData['form_version'] }}</p>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm admin-notes-panel">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 text-dark">Admin notes</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Internal notes for your team. Not visible to the applicant.</p>
                        <form method="POST" action="{{ route('admin.artisan-applications.notes', $application) }}">
                            @csrf
                            <textarea name="admin_notes" rows="8" class="form-control mb-3" placeholder="Add review notes...">{{ old('admin_notes', $application->admin_notes) }}</textarea>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="mdi mdi-content-save-outline me-1"></i> Save notes
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form method="POST" action="{{ route('admin.artisan-applications.reject', $application) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title text-dark" id="rejectModalLabel">Reject application</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">The applicant may submit a new application after rejection.</p>
                    <label for="rejection_reason" class="form-label text-dark">Rejection reason</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="4" class="form-control @error('rejection_reason') is-invalid @enderror" required placeholder="Explain why this application was not approved...">{{ old('rejection_reason') }}</textarea>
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
