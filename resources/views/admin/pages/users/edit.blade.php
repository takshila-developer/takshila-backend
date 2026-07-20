@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Edit User</h4>

        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('admin.users.update', $user) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}" required>
                            @error('username')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                            @error('email')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                            @error('phone')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control">
                            <small class="text-muted">Leave blank to keep the current password.</small>
                            @error('password')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="password_confirmation" class="form-control">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="dob" class="form-control" value="{{ old('dob', optional($user->dob)->format('Y-m-d')) }}">
                            @error('dob')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">School</label>
                            <input type="text" name="school" class="form-control" value="{{ old('school', $user->school) }}">
                            @error('school')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-control" value="{{ old('location', $user->location) }}">
                            @error('location')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-check-inline">
                            <input type="hidden" name="active" value="0">
                            <input type="checkbox" name="active" value="1" class="form-check-input" id="active" {{ old('active', $user->active) ? 'checked' : '' }}>
                            <label class="form-check-label" for="active">Active</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="hidden" name="email_verified" value="0">
                            <input type="checkbox" name="email_verified" value="1" class="form-check-input" id="email_verified" {{ old('email_verified', (bool) $user->email_verified_at) ? 'checked' : '' }}>
                            <label class="form-check-label" for="email_verified">Email verified</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="hidden" name="is_artisan" value="0">
                            <input type="checkbox" name="is_artisan" value="1" class="form-check-input" id="is_artisan" {{ old('is_artisan', $user->is_artisan) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_artisan">Artisan</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Roles</label>
                        @php
                            $selectedRoles = old('roles', $user->roles->pluck('name')->all());
                        @endphp
                        <div class="border rounded p-3">
                            @forelse ($roles as $role)
                                <div class="form-check">
                                    <input
                                        type="checkbox"
                                        name="roles[]"
                                        value="{{ $role->name }}"
                                        class="form-check-input"
                                        id="role_{{ $role->id }}"
                                        {{ in_array($role->name, $selectedRoles, true) ? 'checked' : '' }}
                                    >
                                    <label class="form-check-label" for="role_{{ $role->id }}">
                                        {{ $role->name }}
                                        @if ($role->name === 'super_admin')
                                            <span class="text-muted small">(full admin portal access)</span>
                                        @endif
                                    </label>
                                </div>
                            @empty
                                <span class="text-muted">No roles found. Run the role permission seeder first.</span>
                            @endforelse
                        </div>
                        @error('roles')<div class="text-danger">{{ $message }}</div>@enderror
                        @error('roles.*')<div class="text-danger">{{ $message }}</div>@enderror
                        @error('active')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Update User</button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-primary">View Profile</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
