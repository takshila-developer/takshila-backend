@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold text-dark mb-4">Edit merchant #{{ $merchant->id }}</h4>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.merchants.update', $merchant) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Provider</label>
                        <select name="provider_id" class="form-control" required>
                            @foreach ($providers as $p)
                                <option value="{{ $p->id }}" {{ (int)$merchant->provider_id === (int)$p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account</label>
                        <select name="account_id" class="form-control" required>
                            @foreach ($accounts as $a)
                                <option value="{{ $a->id }}" {{ (int)$merchant->account_id === (int)$a->id ? 'selected' : '' }}>{{ $a->provider->name ?? '' }} — {{ $a->name ?? $a->id }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $merchant->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Config JSON</label>
                        <textarea name="config_json" class="form-control font-monospace" rows="6">{{ old('config_json', json_encode($merchant->config ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) }}</textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="st" {{ old('status', $merchant->status) ? 'checked' : '' }}>
                        <label class="form-check-label" for="st">Active</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.integrations.index') }}#merchants" class="btn btn-outline-secondary">Back</a>
                </form>
            </div>
        </div>
    </div>
@endsection
