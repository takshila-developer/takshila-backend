@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light">Settings /</span> API Credentials</h4>

        <div class="row">
            <div class="col-xxl">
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
                        <h5 class="mb-0">Credentials</h5>
                        <small class="text-muted">Leave value blank to keep current. Secrets are encrypted.</small>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.credentials.update') }}" method="POST">
                            @csrf

                            @foreach ($knownServices as $service => $label)
                                @php
                                    $credential = $credentials->firstWhere('service', $service);
                                    $currentValue = $credential && $credential->value ? $credential->value : null;
                                @endphp
                                <div class="row mb-4 align-items-center">
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">{{ $label }}</label>
                                        <span class="badge bg-{{ $currentValue ? 'success' : 'secondary' }} ms-1">
                                            {{ $currentValue ? 'Configured' : 'Not set' }}
                                        </span>
                                    </div>
                                    <div class="col-md-5">
                                        @if ($currentValue)
                                            <div class="input-group">
                                                <input type="password"
                                                    name="credentials[{{ $service }}][value]"
                                                    class="form-control font-monospace"
                                                    placeholder="Enter new key to update"
                                                    autocomplete="off"
                                                    id="input-{{ $service }}">
                                                <input type="text"
                                                    class="form-control font-monospace d-none"
                                                    value="{{ $currentValue }}"
                                                    readonly
                                                    id="preview-{{ $service }}">
                                                <button type="button" class="btn btn-outline-secondary" id="toggle-{{ $service }}"
                                                    onclick="togglePreview('{{ $service }}')">
                                                    <i class="bx bx-show" id="icon-{{ $service }}"></i> <span id="label-{{ $service }}">Show</span>
                                                </button>
                                            </div>
                                        @else
                                            <input type="password"
                                                name="credentials[{{ $service }}][value]"
                                                class="form-control font-monospace"
                                                placeholder="Enter key"
                                                autocomplete="off">
                                        @endif
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="credentials[{{ $service }}][status]" value="0">
                                            <input type="checkbox"
                                                name="credentials[{{ $service }}][status]"
                                                value="1"
                                                class="form-check-input"
                                                id="status-{{ $service }}"
                                                {{ ($credential && $credential->status) || !$credential ? 'checked' : '' }}>
                                            <label class="form-check-label" for="status-{{ $service }}">Active</label>
                                        </div>
                                    </div>
                                    @if ($credential && $credential->last_used_at)
                                        <div class="col-md-2 text-muted small">
                                            Last used: {{ $credential->last_used_at->diffForHumans() }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach

                            <hr class="my-4">
                            <div class="row mt-4">
                                <div class="col-sm-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bx bx-save"></i> Save Credentials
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

@section('script')
<script>
function togglePreview(service) {
    const input = document.getElementById('input-' + service);
    const preview = document.getElementById('preview-' + service);
    const icon = document.getElementById('icon-' + service);
    const label = document.getElementById('label-' + service);

    if (preview.classList.contains('d-none')) {
        input.classList.add('d-none');
        preview.classList.remove('d-none');
        icon.className = 'bx bx-hide';
        label.textContent = 'Hide';
    } else {
        input.classList.remove('d-none');
        preview.classList.add('d-none');
        icon.className = 'bx bx-show';
        label.textContent = 'Show';
    }
}
</script>
@endsection
