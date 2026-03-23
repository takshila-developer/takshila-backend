@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light">Settings /</span> Image Generation Prompt</h4>

        <div class="row">
            <div class="col-12">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Prompt Template</h5>
                        <small class="text-muted">Placeholders: {metal}, {stone_type}, {stone_shape}, {quality}, {center_stone_carat}, {ring_design}</small>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.settings.prompt.update') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Image Generation Prompt Template</label>
                                <textarea name="image_prompt_template" class="form-control font-monospace" rows="14" required>{{ old('image_prompt_template', $imagePrompt?->value ?? '') }}</textarea>
                            </div>
                            <div class="row mt-4">
                                <div class="col-sm-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bx bx-save"></i> Save Prompt
                                    </button>
                                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary ms-2">
                                        <i class="bx bx-arrow-back"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
