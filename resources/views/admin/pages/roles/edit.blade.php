@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        @php
            $isSuperAdmin = $role->guard_name === \App\Support\AdminPermissions::GUARD
                && $role->name === \App\Support\AdminPermissions::SUPER_ADMIN_ROLE;
            $label = $role->guard_name === 'web'
                ? \App\Support\UserPermissions::roleLabel($role->name)
                : \App\Support\AdminPermissions::roleLabel($role->name);
        @endphp

        <div class="mb-4">
            <h4 class="fw-bold mb-1 text-dark">Edit Role — {{ $label }}</h4>
            <p class="text-muted mb-0">
                <code>{{ $role->name }}</code>
                <span class="badge bg-{{ $role->guard_name === 'admin' ? 'dark' : 'info' }} ms-1">{{ $role->guard_name }}</span>
            </p>
        </div>

        @if ($isSuperAdmin)
            <div class="alert alert-warning">
                The <strong>superadmin</strong> role is protected. It always keeps every permission. You cannot rename or delete it.
            </div>
        @endif

        <form action="{{ route('admin.roles.update', $role) }}" method="POST" id="roleForm">
            @csrf
            @method('PUT')

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted mb-3">1. Basics</h6>
                    <div class="row g-3">
                        <div class="col-md-8">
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
                        <div class="col-md-4">
                            <label class="form-label">Guard</label>
                            <input type="text" class="form-control" value="{{ $role->guard_name }}" readonly>
                            <small class="text-muted">Cannot change after create.</small>
                        </div>
                        @if ($role->guard_name === \App\Support\UserPermissions::GUARD)
                            <div class="col-md-6">
                                <label class="form-label">Affiliate bonus %</label>
                                <input
                                    type="number"
                                    name="affiliate_bonus_percentage"
                                    class="form-control"
                                    value="{{ old('affiliate_bonus_percentage', $role->affiliate_bonus_percentage ?? 0) }}"
                                    min="0"
                                    max="{{ (float) config('affiliate.max_commission_percentage', 15) }}"
                                    step="0.01"
                                    {{ $isSuperAdmin ? 'readonly' : '' }}
                                >
                                <small class="text-muted">
                                    Added to percentage commissions for affiliates with this role (capped at {{ config('affiliate.max_commission_percentage', 15) }}% total).
                                </small>
                                @error('affiliate_bonus_percentage')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="text-uppercase text-muted mb-1">2. Permissions</h6>
                            <small class="text-muted"><span id="selectedCount">0</span> selected</small>
                        </div>
                        @unless ($isSuperAdmin)
                            <div class="d-flex flex-wrap gap-2">
                                <input type="search" id="permissionSearch" class="form-control form-control-sm" placeholder="Filter permissions…" style="min-width: 200px;">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAllPermissions">Select all</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPermissions">Clear</button>
                            </div>
                        @endunless
                    </div>
                    @error('permissions')
                        <div class="text-danger mb-2">{{ $message }}</div>
                    @enderror

                    @php $selected = old('permissions', $selectedPermissions); @endphp
                    @foreach ($permissionGroups as $group => $permissions)
                        <div class="border rounded p-3 mb-3 permission-group">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>{{ $group }}</strong>
                                @unless ($isSuperAdmin)
                                    <button type="button" class="btn btn-sm btn-link p-0 toggle-group" data-group="{{ Str::slug($group) }}">Toggle group</button>
                                @endunless
                            </div>
                            <div class="row">
                                @foreach ($permissions as $name => $label)
                                    <div class="col-md-6 col-lg-4 permission-item" data-search="{{ $label }} {{ $name }} {{ $group }}">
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
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ $isSuperAdmin ? 'Refresh Permissions' : 'Update Role' }}</button>
                <a href="{{ route('admin.roles.index', ['guard' => $role->guard_name]) }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@section('script')
<script>
    function updateSelectedCount() {
        var count = document.querySelectorAll('.permission-checkbox:checked').length;
        var el = document.getElementById('selectedCount');
        if (el) el.textContent = String(count);
    }
    updateSelectedCount();

    @unless ($isSuperAdmin)
    document.getElementById('selectAllPermissions')?.addEventListener('click', function () {
        document.querySelectorAll('.permission-checkbox').forEach(function (el) { el.checked = true; });
        updateSelectedCount();
    });
    document.getElementById('clearAllPermissions')?.addEventListener('click', function () {
        document.querySelectorAll('.permission-checkbox').forEach(function (el) { el.checked = false; });
        updateSelectedCount();
    });
    document.querySelectorAll('.toggle-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = btn.getAttribute('data-group');
            var boxes = document.querySelectorAll('.group-' + group);
            var allChecked = Array.prototype.every.call(boxes, function (el) { return el.checked; });
            boxes.forEach(function (el) { el.checked = !allChecked; });
            updateSelectedCount();
        });
    });
    document.getElementById('roleForm')?.addEventListener('change', function (e) {
        if (e.target.classList.contains('permission-checkbox')) updateSelectedCount();
    });
    document.getElementById('permissionSearch')?.addEventListener('input', function (e) {
        var q = (e.target.value || '').toLowerCase().trim();
        document.querySelectorAll('.permission-group').forEach(function (groupEl) {
            var anyVisible = false;
            groupEl.querySelectorAll('.permission-item').forEach(function (item) {
                var text = (item.getAttribute('data-search') || '').toLowerCase();
                var show = !q || text.indexOf(q) !== -1;
                item.classList.toggle('d-none', !show);
                if (show) anyVisible = true;
            });
            groupEl.classList.toggle('d-none', !anyVisible);
        });
    });
    @endunless
</script>
@endsection
