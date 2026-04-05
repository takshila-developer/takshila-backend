@extends('admin.layouts.app')

@section('content')
    @php
        $stripeOnly = isset($scope) && $scope === 'payment';
        $aiOnly = isset($scope) && $scope === 'ai';
    @endphp
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold text-dark mb-4">Add API account</h4>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.accounts.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Provider</label>
                        <select name="provider_id" id="provider_id" class="form-control" required
                            @if (!$stripeOnly && !$aiOnly) onchange="window.toggleAccountKeyFields()" @endif>
                            @foreach ($providers as $p)
                                <option value="{{ $p->id }}" data-code="{{ $p->code }}">{{ $p->name }} ({{ $p->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name (optional)</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}">
                    </div>
                    <div id="api-key-field" class="mb-3 @if ($stripeOnly) d-none @endif">
                        <label class="form-label">API key</label>
                        <input type="password" name="api_key" class="form-control" autocomplete="off">
                    </div>
                    <div id="stripe-fields" class="@if ($aiOnly) d-none @endif">
                        <div class="mb-3">
                            <label class="form-label">Secret key</label>
                            <input type="password" name="secret_key" class="form-control" autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Publishable key</label>
                            <input type="password" name="publishable_key" class="form-control" autocomplete="off">
                        </div>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="hidden" name="status" value="0">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="st" checked>
                        <label class="form-check-label" for="st">Active</label>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="hidden" name="is_default" value="0">
                        <input type="checkbox" name="is_default" value="1" class="form-check-input" id="def">
                        <label class="form-check-label" for="def">Default for this provider</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.integrations.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
    @if (!$stripeOnly && !$aiOnly)
        <script>
            window.toggleAccountKeyFields = function () {
                var sel = document.getElementById('provider_id');
                var opt = sel.options[sel.selectedIndex];
                var stripe = opt.getAttribute('data-code') === 'stripe';
                document.getElementById('stripe-fields').classList.toggle('d-none', !stripe);
                document.getElementById('api-key-field').classList.toggle('d-none', stripe);
            };
            document.addEventListener('DOMContentLoaded', window.toggleAccountKeyFields);
        </script>
    @endif
@endsection
