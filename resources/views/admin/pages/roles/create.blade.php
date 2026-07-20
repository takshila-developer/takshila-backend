@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Create Role</h4>

        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('admin.roles.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Role Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. order_manager" required>
                        <small class="text-muted">Lowercase letters, numbers, and underscores only.</small>
                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Guard <span class="text-danger">*</span></label>
                        <select name="guard_name" id="guard_name" class="form-select" required>
                            <option value="admin" {{ old('guard_name', 'admin') === 'admin' ? 'selected' : '' }}>admin (staff portal)</option>
                            <option value="web" {{ old('guard_name') === 'web' ? 'selected' : '' }}>web (users / artisan)</option>
                        </select>
                        @error('guard_name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Permissions</label>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAllPermissions">Select all</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPermissions">Clear all</button>
                            </div>
                        </div>
                        @error('permissions')
                            <div class="text-danger mb-2">{{ $message }}</div>
                        @enderror
                        @error('permissions.*')
                            <div class="text-danger mb-2">{{ $message }}</div>
                        @enderror

                        @php $selected = old('permissions', []); @endphp

                        <div id="permissions-admin" class="permission-catalog" data-guard="admin">
                            @foreach ($adminPermissionGroups as $group => $permissions)
                                @include('admin.pages.roles._permission_group', [
                                    'group' => $group,
                                    'permissions' => $permissions,
                                    'selected' => $selected,
                                    'prefix' => 'admin',
                                ])
                            @endforeach
                        </div>

                        <div id="permissions-web" class="permission-catalog d-none" data-guard="web">
                            @foreach ($userPermissionGroups as $group => $permissions)
                                @include('admin.pages.roles._permission_group', [
                                    'group' => $group,
                                    'permissions' => $permissions,
                                    'selected' => $selected,
                                    'prefix' => 'web',
                                ])
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create Role</button>
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    function activeCatalog() {
        return document.querySelector('.permission-catalog:not(.d-none)');
    }

    function setGuard(guard) {
        document.querySelectorAll('.permission-catalog').forEach(function (el) {
            var isActive = el.getAttribute('data-guard') === guard;
            el.classList.toggle('d-none', !isActive);
            el.querySelectorAll('.permission-checkbox').forEach(function (box) {
                box.disabled = !isActive;
            });
        });
    }

    document.getElementById('guard_name')?.addEventListener('change', function (e) {
        setGuard(e.target.value);
    });

    document.getElementById('selectAllPermissions')?.addEventListener('click', function () {
        activeCatalog()?.querySelectorAll('.permission-checkbox').forEach(function (el) { el.checked = true; });
    });
    document.getElementById('clearAllPermissions')?.addEventListener('click', function () {
        activeCatalog()?.querySelectorAll('.permission-checkbox').forEach(function (el) { el.checked = false; });
    });
    document.querySelectorAll('.toggle-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = btn.getAttribute('data-group');
            var catalog = activeCatalog();
            if (!catalog) return;
            var boxes = catalog.querySelectorAll('.group-' + group);
            var allChecked = Array.prototype.every.call(boxes, function (el) { return el.checked; });
            boxes.forEach(function (el) { el.checked = !allChecked; });
        });
    });

    setGuard(document.getElementById('guard_name')?.value || 'admin');
</script>
@endsection
