@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold text-dark mb-4">Add merchant</h4>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.merchants.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Payment provider</label>
                        <select name="provider_id" class="form-control" required>
                            @foreach ($providers as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account</label>
                        <select name="account_id" class="form-control" required>
                            @foreach ($accounts as $a)
                                <option value="{{ $a->id }}">{{ $a->provider->name ?? '' }} — {{ $a->name ?? $a->id }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required value="{{ old('name') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Config JSON</label>
                        <textarea name="config_json" class="form-control font-monospace" rows="4" placeholder='{"currency":"usd"}'>{{ old('config_json') }}</textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="st" checked>
                        <label class="form-check-label" for="st">Active</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.integrations.index') }}#merchants" class="btn btn-outline-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection
