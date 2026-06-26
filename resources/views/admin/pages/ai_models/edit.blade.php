@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold text-dark mb-4">Edit AI model #{{ $aiModel->id }}</h4>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.ai-models.update', $aiModel) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Provider</label>
                        <select name="provider_id" class="form-control" required>
                            @foreach ($providers as $p)
                                <option value="{{ $p->id }}" {{ (int)$aiModel->provider_id === (int)$p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account</label>
                        <select name="account_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($accounts as $a)
                                <option value="{{ $a->id }}" {{ (int)($aiModel->account_id ?? 0) === (int)$a->id ? 'selected' : '' }}>{{ $a->provider->name ?? '' }} — {{ $a->name ?? $a->id }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $aiModel->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-control" required>
                            @foreach (['text','image','video'] as $t)
                                <option value="{{ $t }}" {{ old('type', $aiModel->type) === $t ? 'selected' : '' }}>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Config JSON</label>
                        <textarea name="config_json" class="form-control font-monospace" rows="10">{{ old('config_json', json_encode($aiModel->config ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) }}</textarea>
                        <small class="text-muted">Image size &amp; API params per provider — see integration docs or team wiki. Keys: OpenAI <code>size</code>; Gemini <code>generationConfig.imageConfig</code>; FLUX <code>width</code>/<code>height</code>.</small>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="st" {{ old('status', $aiModel->status) ? 'checked' : '' }}>
                        <label class="form-check-label" for="st">Active</label>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_default" value="1" class="form-check-input" id="def" {{ old('is_default', $aiModel->is_default) ? 'checked' : '' }}>
                        <label class="form-check-label" for="def">Default</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.integrations.index') }}#ai-models" class="btn btn-outline-secondary">Back</a>
                </form>
            </div>
        </div>
    </div>
@endsection
