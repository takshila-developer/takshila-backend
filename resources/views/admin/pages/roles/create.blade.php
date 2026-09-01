@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="mb-4">
            <h4 class="fw-bold mb-1 text-dark">Create Role</h4>
            <p class="text-muted mb-0">Pick a guard, name the role, then tick the modules it can access.</p>
        </div>

        <form action="{{ route('admin.roles.store') }}" method="POST" id="roleForm">
            @csrf

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted mb-3">1. Basics</h6>

                    <div class="mb-3">
                        <label class="form-label">Who is this role for? <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="border rounded p-3 d-block h-100 {{ old('guard_name', request('guard', 'admin')) === 'admin' ? 'border-primary' : '' }}" style="cursor:pointer">
                                    <input type="radio" name="guard_name" value="admin" class="form-check-input me-2" id="guard_admin"
                                        {{ old('guard_name', request('guard', 'admin')) === 'admin' ? 'checked' : '' }}>
                                    <strong>Staff portal</strong>
                                    <div class="small text-muted mt-1">Admins, order managers, content editors, support…</div>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="border rounded p-3 d-block h-100 {{ old('guard_name', request('guard')) === 'web' ? 'border-primary' : '' }}" style="cursor:pointer">
                                    <input type="radio" name="guard_name" value="web" class="form-check-input me-2" id="guard_web"
                                        {{ old('guard_name', request('guard')) === 'web' ? 'checked' : '' }}>
                                    <strong>Web users</strong>
                                    <div class="small text-muted mt-1">Customers and merchants on the website</div>
                                </label>
                            </div>
                        </div>
                        @error('guard_name')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. order_manager" required autocomplete="off">
                        <small class="text-muted">Lowercase letters, numbers, and underscores only.</small>
                        @error('name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-0" id="affiliate-bonus-wrap">
                        <label class="form-label">Affiliate bonus %</label>
                        <input
                            type="number"
                            name="affiliate_bonus_percentage"
                            id="affiliate_bonus_percentage"
                            class="form-control"
                            value="{{ old('affiliate_bonus_percentage', 0) }}"
                            min="0"
                            max="{{ (float) config('affiliate.max_commission_percentage', 15) }}"
                            step="0.01"
                        >
                        <small class="text-muted">
                            Added to percentage commissions when this web role is on the affiliate (capped at {{ config('affiliate.max_commission_percentage', 15) }}% total). Staff roles ignore this.
                        </small>
                        @error('affiliate_bonus_percentage')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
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
                        <div class="d-flex flex-wrap gap-2">
                            <input type="search" id="permissionSearch" class="form-control form-control-sm" placeholder="Filter permissions…" style="min-width: 200px;">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAllPermissions">Select all</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPermissions">Clear</button>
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
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Create Role</button>
                <a href="{{ route('admin.roles.index', ['guard' => old('guard_name', request('guard', 'admin'))]) }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@section('script')
<script>
    function activeCatalog() {
        return document.querySelector('.permission-catalog:not(.d-none)');
    }

    function updateSelectedCount() {
        var catalog = activeCatalog();
        var count = catalog ? catalog.querySelectorAll('.permission-checkbox:checked').length : 0;
        var el = document.getElementById('selectedCount');
        if (el) el.textContent = String(count);
    }

    function setGuard(guard) {
        document.querySelectorAll('.permission-catalog').forEach(function (el) {
            var isActive = el.getAttribute('data-guard') === guard;
            el.classList.toggle('d-none', !isActive);
            el.querySelectorAll('.permission-checkbox').forEach(function (box) {
                box.disabled = !isActive;
            });
        });
        document.querySelectorAll('input[name="guard_name"]').forEach(function (radio) {
            var card = radio.closest('label');
            if (card) card.classList.toggle('border-primary', radio.checked);
        });
        var bonusWrap = document.getElementById('affiliate-bonus-wrap');
        var bonusInput = document.getElementById('affiliate_bonus_percentage');
        if (bonusWrap) bonusWrap.classList.toggle('d-none', guard !== 'web');
        if (bonusInput) bonusInput.disabled = guard !== 'web';
        updateSelectedCount();
    }

    document.querySelectorAll('input[name="guard_name"]').forEach(function (radio) {
        radio.addEventListener('change', function (e) {
            setGuard(e.target.value);
        });
    });

    document.getElementById('selectAllPermissions')?.addEventListener('click', function () {
        activeCatalog()?.querySelectorAll('.permission-checkbox:not(:disabled)').forEach(function (el) { el.checked = true; });
        updateSelectedCount();
    });
    document.getElementById('clearAllPermissions')?.addEventListener('click', function () {
        activeCatalog()?.querySelectorAll('.permission-checkbox:not(:disabled)').forEach(function (el) { el.checked = false; });
        updateSelectedCount();
    });
    document.querySelectorAll('.toggle-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = btn.getAttribute('data-group');
            var catalog = activeCatalog();
            if (!catalog) return;
            var boxes = catalog.querySelectorAll('.group-' + group);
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
        var catalog = activeCatalog();
        if (!catalog) return;
        catalog.querySelectorAll('.permission-group').forEach(function (groupEl) {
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

    var initial = document.querySelector('input[name="guard_name"]:checked')?.value || 'admin';
    setGuard(initial);
</script>
@endsection
