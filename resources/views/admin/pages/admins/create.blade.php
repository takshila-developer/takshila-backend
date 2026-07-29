@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="mb-4">
            <h4 class="fw-bold mb-1 text-dark">Create Admin</h4>
            <p class="text-muted mb-0">Staff accounts need at least one portal role to sign in.</p>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('admin.admins.store') }}" method="POST">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                            @error('email')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required>
                            @error('password')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input type="hidden" name="active" value="0">
                            <input type="checkbox" name="active" value="1" class="form-check-input" id="active" {{ old('active', '1') ? 'checked' : '' }}>
                            <label class="form-check-label" for="active">Active</label>
                        </div>
                        @error('active')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Roles <span class="text-danger">*</span></label>
                        <p class="small text-muted mb-2">Select what this admin can do in the portal.</p>
                        <div class="row g-2">
                            @foreach ($roles as $role)
                                @php
                                    $roleLabel = \App\Support\AdminPermissions::roleLabel($role->name);
                                    $roleDesc = \App\Support\AdminPermissions::roleDescriptions()[$role->name] ?? null;
                                @endphp
                                <div class="col-md-6">
                                    <label class="border rounded p-3 d-block h-100" style="cursor:pointer">
                                        <input
                                            type="checkbox"
                                            name="roles[]"
                                            value="{{ $role->name }}"
                                            class="form-check-input me-2"
                                            id="role_{{ $role->id }}"
                                            {{ in_array($role->name, old('roles', []), true) ? 'checked' : '' }}
                                        >
                                        <strong>{{ $roleLabel }}</strong>
                                        <div class="small text-muted"><code>{{ $role->name }}</code></div>
                                        @if ($roleDesc)
                                            <div class="small text-muted mt-1">{{ $roleDesc }}</div>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('roles')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                        @error('roles.*')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create</button>
                        <a href="{{ route('admin.admins.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
