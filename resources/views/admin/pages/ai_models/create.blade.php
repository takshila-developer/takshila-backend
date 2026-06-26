@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold text-dark mb-4">Add AI model</h4>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.ai-models.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Provider</label>
                        <select name="provider_id" class="form-control" required>
                            @foreach ($providers as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account (optional — uses provider default if empty)</label>
                        <select name="account_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($accounts as $a)
                                <option value="{{ $a->id }}">{{ $a->provider->name ?? '' }} — {{ $a->name ?? $a->id }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name (e.g. gpt-image-2)</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-control" required>
                            <option value="image" selected>image</option>
                            <option value="text">text</option>
                            <option value="video">video</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Config JSON (optional)</label>
                        <textarea name="config_json" class="form-control font-monospace" rows="6" placeholder='{"model_name":"gpt-image-2"}'>{{ old('config_json', '{"model_name":"gpt-image-2"}') }}</textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="st" checked>
                        <label class="form-check-label" for="st">Active</label>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_default" value="1" class="form-check-input" id="def">
                        <label class="form-check-label" for="def">Default for provider + type</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.integrations.index') }}#ai-models" class="btn btn-outline-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection
