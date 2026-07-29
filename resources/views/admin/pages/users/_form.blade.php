@php
    /** @var \App\Models\User|null $user */
    $isEdit = isset($user);
    $selectedRoleIds = array_map('intval', old('roles', $isEdit ? $user->roles->pluck('id')->all() : []));
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $user->name ?? '') }}" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" value="{{ old('username', $user->username ?? '') }}" placeholder="Auto-generated if empty">
        <small class="text-muted">Letters, numbers, dashes and underscores only.</small>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email ?? '') }}" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone ?? '') }}">
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Password @unless($isEdit)<span class="text-danger">*</span>@endunless</label>
        <input type="password" name="password" class="form-control" @unless($isEdit) required @endunless>
        @if ($isEdit)
            <small class="text-muted">Leave blank to keep the current password.</small>
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Confirm Password @unless($isEdit)<span class="text-danger">*</span>@endunless</label>
        <input type="password" name="password_confirmation" class="form-control" @unless($isEdit) required @endunless>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Date of Birth</label>
        <input type="date" name="dob" class="form-control" value="{{ old('dob', isset($user) && $user->dob ? $user->dob->format('Y-m-d') : '') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">School</label>
        <input type="text" name="school" class="form-control" value="{{ old('school', $user->school ?? '') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Location</label>
        <input type="text" name="location" class="form-control" value="{{ old('location', $user->location ?? '') }}">
    </div>
</div>

<div class="mb-3">
    <div class="form-check form-check-inline">
        <input type="hidden" name="active" value="0">
        <input type="checkbox" name="active" value="1" class="form-check-input" id="active" {{ old('active', $isEdit ? $user->active : '1') ? 'checked' : '' }}>
        <label class="form-check-label" for="active">Active</label>
    </div>
    <div class="form-check form-check-inline">
        <input type="hidden" name="email_verified" value="0">
        <input type="checkbox" name="email_verified" value="1" class="form-check-input" id="email_verified" {{ old('email_verified', $isEdit ? (bool) $user->email_verified_at : false) ? 'checked' : '' }}>
        <label class="form-check-label" for="email_verified">Email verified</label>
    </div>
    <div class="form-check form-check-inline">
        <input type="hidden" name="is_artisan" value="0">
        <input type="checkbox" name="is_artisan" value="1" class="form-check-input" id="is_artisan" {{ old('is_artisan', $isEdit ? $user->is_artisan : false) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_artisan">Artisan portal</label>
    </div>
</div>
@php
    $merchantRoleId = null;
    foreach ($roles as $guardRoles) {
        foreach ($guardRoles as $role) {
            if ($role->guard_name === 'web' && $role->name === \App\Support\UserPermissions::MERCHANT_ROLE) {
                $merchantRoleId = $role->id;
            }
        }
    }
@endphp
@if ($merchantRoleId)
<script>
document.addEventListener('DOMContentLoaded', function () {
    var artisanBox = document.getElementById('is_artisan');
    var merchantBox = document.getElementById('role_{{ $merchantRoleId }}');
    if (!artisanBox || !merchantBox) return;

    function syncFromMerchant() {
        artisanBox.checked = merchantBox.checked;
    }
    function syncFromArtisan() {
        merchantBox.checked = artisanBox.checked;
    }

    merchantBox.addEventListener('change', syncFromMerchant);
    artisanBox.addEventListener('change', syncFromArtisan);
    syncFromMerchant();
});
</script>
@endif

<div class="mb-3">
    <label class="form-label">Roles</label>
    <div class="border rounded p-3">
        @forelse ($roles as $guard => $guardRoles)
            <div class="mb-3 {{ !$loop->last ? 'border-bottom pb-3' : '' }}">
                <div class="d-flex align-items-center mb-2">
                    <strong class="me-2">{{ $guard === 'web' ? 'User roles' : 'Admin roles' }}</strong>
                    <span class="badge bg-{{ $guard === 'web' ? 'info' : 'dark' }}">{{ $guard }}</span>
                </div>
                @foreach ($guardRoles as $role)
                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="roles[]"
                            value="{{ $role->id }}"
                            class="form-check-input"
                            id="role_{{ $role->id }}"
                            {{ in_array((int) $role->id, $selectedRoleIds, true) ? 'checked' : '' }}
                        >
                        <label class="form-check-label" for="role_{{ $role->id }}">
                            @if ($role->guard_name === 'admin')
                                {{ \App\Support\AdminPermissions::roleLabel($role->name) }}
                                <span class="text-muted small">({{ $role->name }} · portal)</span>
                            @else
                                {{ \App\Support\UserPermissions::roleLabel($role->name) }}
                                <span class="text-muted small">({{ $role->name }} · web)</span>
                            @endif
                        </label>
                    </div>
                @endforeach
            </div>
        @empty
            <span class="text-muted">No roles found. Run <code>php artisan db:seed --class=RolePermissionSeeder</code>.</span>
        @endforelse
    </div>
</div>
