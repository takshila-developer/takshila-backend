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

                @php
                    $placeholders = '{metal}, {stone_type}, {stone_shape}, {quality}, {center_stone_carat}, {ring_design}, {design_details}, {product_type}, {product_type_slug}';
                @endphp

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0">Default prompt (fallback)</h5>
                        <small class="text-muted">Placeholders: {{ $placeholders }}</small>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            Used when a product type has no row in <code class="small">settings</code> for its template, or when the type cannot be resolved.
                            Each type is stored as <code class="small">image_generation_prompt_template_{slug}</code> (e.g. <code class="small">…_ring</code>, <code class="small">…_necklace</code>).
                        </p>
                        <form action="{{ route('admin.settings.prompt.update') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Global image generation prompt template</label>
                                <textarea name="image_prompt_template" class="form-control font-monospace" rows="12" required>{{ old('image_prompt_template', $imagePrompt?->value ?? '') }}</textarea>
                            </div>

                            <div class="card border mb-4">
                                <div class="card-header py-2">
                                    <h6 class="mb-0">Per product type (<code class="small">settings</code> table)</h6>
                                    <small class="text-muted">Leave empty to remove the setting and fall back to the global template above.</small>
                                </div>
                                <div class="card-body">
                                    @forelse ($productTypes ?? [] as $type)
                                        <div class="mb-4">
                                            <label class="form-label fw-semibold">{{ $type->name }} <span class="text-muted font-monospace small">({{ $type->slug }})</span></label>
                                            <div class="text-muted font-monospace small mb-1">{{ \App\Models\Setting::imagePromptKeyForSlug($type->slug) }}</div>
                                            <textarea
                                                name="type_prompts[{{ $type->slug }}]"
                                                class="form-control font-monospace small"
                                                rows="8"
                                                placeholder="Template for {{ $type->name }}…"
                                            >{{ old('type_prompts.' . $type->slug, $typePromptsBySlug[$type->slug] ?? '') }}</textarea>
                                        </div>
                                    @empty
                                        <p class="text-muted mb-0">No product types found. Run migrations and seeders.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="row mt-2">
                                <div class="col-sm-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bx bx-save"></i> Save all prompts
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
