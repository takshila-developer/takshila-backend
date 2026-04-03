@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark mb-0"><span class="text-muted fw-light">Settings /</span> API Credentials</h4>
            <a href="{{ route('admin.credentials.create') }}" class="btn btn-primary">
                <i class="bx bx-plus"></i> Add Credential
            </a>
        </div>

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
                        <h5 class="mb-0">Credentials</h5>
                        <small class="text-muted">Secrets are not displayed. Edit to rotate keys.</small>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Service</th>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th>Default</th>
                                        <th>Last used</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($credentials as $credential)
                                        @php
                                            $value = is_array($credential->value) ? $credential->value : [];
                                            $modelName = $value['model_name'] ?? null;
                                        @endphp
                                        <tr>
                                            <td class="text-muted">{{ $credential->type ?? '-' }}</td>
                                            <td class="text-capitalize">{{ $credential->service }}</td>
                                            <td>{{ $credential->name }}</td>
                                            <td>
                                                <span class="badge bg-{{ $credential->status ? 'success' : 'secondary' }}">
                                                    {{ $credential->status ? 'Active' : 'Inactive' }}
                                                </span>
                                                @if (!empty($modelName))
                                                    <div class="text-muted small">model: {{ $modelName }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($credential->is_default)
                                                    <span class="badge bg-primary">Default</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-muted small">
                                                {{ $credential->last_used_at ? $credential->last_used_at->diffForHumans() : '-' }}
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('admin.credentials.edit', $credential) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bx bx-edit"></i> Edit
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                No credentials yet. Click “Add Credential”.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
