@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0 text-dark">{{ $job->title }}</h4>
            <div>
                <a href="{{ route('admin.careers.jobs.edit', $job->id) }}" class="btn btn-primary btn-sm">Edit</a>
                <a href="{{ route('admin.careers.jobs.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Slug</dt><dd class="col-sm-9">{{ $job->slug }}</dd>
                    <dt class="col-sm-3">Department</dt><dd class="col-sm-9">{{ $job->department }}</dd>
                    <dt class="col-sm-3">City</dt><dd class="col-sm-9">{{ $job->location }}</dd>
                    <dt class="col-sm-3">Country</dt><dd class="col-sm-9">{{ $job->countryLabel() }}</dd>
                    <dt class="col-sm-3">WFH</dt><dd class="col-sm-9">{{ $job->wfhLabel() }}</dd>
                    <dt class="col-sm-3">Type</dt><dd class="col-sm-9">{{ $job->employmentTypeLabel() }}</dd>
                    <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $job->is_published ? 'Published' : 'Draft' }}</dd>
                </dl>

                <hr>
                <h5 class="mb-3">Job Description</h5>
                <div class="job-description-content">
                    {!! $job->description ?: '<p class="text-muted">—</p>' !!}
                </div>

                @if($heroImageUrl)
                    <div class="mt-3">
                        <img src="{{ $heroImageUrl }}" alt="Hero" class="img-thumbnail" style="max-width: 320px;">
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
