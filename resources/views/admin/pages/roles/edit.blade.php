@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Edit Role</h4>

        @php
            $isSuperAdmin = $role->guard_name === \App\Support\AdminPermissions::GUARD
                && $role->name === \App\Support\AdminPermissions::SUPER_ADMIN_ROLE;
        @endphp

        @if ($isSuperAdmin)
            <div class="alert alert-warning">
                The <strong>super_admin</strong> role is protected. It always keeps every permission. You cannot rename or delete it.
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('admin.roles.update', $role) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Role Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            value="{{ old('name', $role->name) }}"
                            {{ $isSuperAdmin ? 'readonly' : 'required' }}
                        >
                        @unless ($isSuperAdmin)
                            <small class="text-muted">Lowercase letters, numbers, and underscores only.</small>
                        @endunless
                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Guard</label>
                        <input type="text" class="form-control" value="{{ $role->guard_name }}" readonly>
                        <small class="text-muted">Guard cannot be changed after create.</small>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Permissions</label>
                            @unless ($isSuperAdmin)
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAllPermissions">Select all</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPermissions">Clear all</button>
                                </div>
                            @endunless
                        </div>
                        @error('permissions')
                            <div class="text-danger mb-2">{{ $message }}</div>
                        @enderror

                        @php $selected = old('permissions', $selectedPermissions); @endphp
                        @foreach ($permissionGroups as $group => $permissions)
                            <div class="border rounded p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>{{ $group }}</strong>
                                    @unless ($isSuperAdmin)
                                        <button type="button" class="btn btn-sm btn-link p-0 toggle-group" data-group="{{ Str::slug($group) }}">Toggle group</button>
                                    @endunless
                                </div>
                                <div class="row">
                                    @foreach ($permissions as $name => $label)
                                        <div class="col-md-6 col-lg-4">
                                            <div class="form-check mb-2">
                                                <input
                                                    type="checkbox"
                                                    name="permissions[]"
                                                    value="{{ $name }}"
                                                    class="form-check-input permission-checkbox group-{{ Str::slug($group) }}"
                                                    id="perm_{{ Str::slug($name, '_') }}"
                                                    {{ in_array($name, $selected, true) || $isSuperAdmin ? 'checked' : '' }}
                                                    {{ $isSuperAdmin ? 'disabled' : '' }}
                                                >
                                                <label class="form-check-label" for="perm_{{ Str::slug($name, '_') }}">
                                                    <span class="d-block">{{ $label }}</span>
                                                    <small class="text-muted">{{ $name }}</small>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Update Role</button>
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
@unless ($isSuperAdmin)
<script>
    document.getElementById('selectAllPermissions')?.addEventListener('click', function () {
        document.querySelectorAll('.permission-checkbox').forEach(function (el) { el.checked = true; });
    });
    document.getElementById('clearAllPermissions')?.addEventListener('click', function () {
        document.querySelectorAll('.permission-checkbox').forEach(function (el) { el.checked = false; });
    });
    document.querySelectorAll('.toggle-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = btn.getAttribute('data-group');
            var boxes = document.querySelectorAll('.group-' + group);
            var allChecked = Array.prototype.every.call(boxes, function (el) { return el.checked; });
            boxes.forEach(function (el) { el.checked = !allChecked; });
        });
    });
</script>
@endunless
@endsection
