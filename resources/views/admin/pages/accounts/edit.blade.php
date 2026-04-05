@extends('admin.layouts.app')

@section('content')
    @php $isStripe = $account->provider && $account->provider->isStripe(); @endphp
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold text-dark mb-4">Edit API account #{{ $account->id }}</h4>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.accounts.update', $account) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Provider</label>
                        <select name="provider_id" id="provider_id" class="form-control" required onchange="window.toggleAccountKeyFields()">
                            @foreach ($providers as $p)
                                <option value="{{ $p->id }}" data-code="{{ $p->code }}" {{ (int)$account->provider_id === (int)$p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $account->name) }}">
                    </div>
                    <div id="api-key-field" class="mb-3 @if ($isStripe) d-none @endif">
                        <label class="form-label">API key (leave blank to keep)</label>
                        <input type="password" name="api_key" class="form-control" autocomplete="off">
                    </div>
                    <div id="stripe-fields" class="@if (!$isStripe) d-none @endif">
                        <div class="mb-3">
                            <label class="form-label">Secret key (leave blank to keep)</label>
                            <input type="password" name="secret_key" class="form-control" autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Publishable key (leave blank to keep)</label>
                            <input type="password" name="publishable_key" class="form-control" autocomplete="off">
                        </div>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="hidden" name="status" value="0">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="st" {{ old('status', $account->status) ? 'checked' : '' }}>
                        <label class="form-check-label" for="st">Active</label>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="hidden" name="is_default" value="0">
                        <input type="checkbox" name="is_default" value="1" class="form-check-input" id="def" {{ old('is_default', $account->is_default) ? 'checked' : '' }}>
                        <label class="form-check-label" for="def">Default for this provider</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.integrations.index') }}" class="btn btn-outline-secondary">Back</a>
                </form>
            </div>
        </div>
    </div>
    <script>
        window.toggleAccountKeyFields = function () {
            var sel = document.getElementById('provider_id');
            var opt = sel.options[sel.selectedIndex];
            var stripe = opt.getAttribute('data-code') === 'stripe';
            document.getElementById('stripe-fields').classList.toggle('d-none', !stripe);
            document.getElementById('api-key-field').classList.toggle('d-none', stripe);
        };
    </script>
@endsection
