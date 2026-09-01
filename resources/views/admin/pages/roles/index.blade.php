@extends('admin.layouts.app')

@push('styles')
<style>
    .roles-tabs {
        display: inline-flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-bottom: 1.25rem;
    }
    .roles-tabs .roles-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.55rem 1rem;
        border-radius: 0.4rem;
        border: 1px solid #e5e7eb;
        background: #f3f4f6;
        color: #1f2937;
        font-weight: 500;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .roles-tabs .roles-tab:hover {
        background: #e5e7eb;
        color: #111827;
        text-decoration: none;
    }
    .roles-tabs .roles-tab.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }
    .roles-tabs .roles-tab.active:hover {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
        filter: brightness(0.92);
    }
    .roles-tabs .roles-tab i {
        font-size: 1.05rem;
        line-height: 1;
    }
    .roles-card .card-header {
        background: #fff;
        border-bottom: 1px solid #eff2f7;
        padding: 1rem 1.25rem;
    }
    .roles-table thead th {
        color: #6c757d;
        font-weight: 600;
        font-size: 0.8125rem;
        text-transform: none;
        border-bottom-width: 1px;
        background: transparent;
    }
    .roles-table tbody td {
        vertical-align: middle;
        padding-top: 1rem;
        padding-bottom: 1rem;
    }
    .roles-table .role-name {
        font-weight: 600;
        color: #212529;
        margin-bottom: 0.15rem;
    }
    .roles-table .role-slug {
        color: #f46a6a;
        background: transparent;
        padding: 0;
        font-size: 0.8125rem;
    }
    .roles-table .role-desc {
        white-space: normal;
        max-width: 420px;
        color: #74788d;
        font-size: 0.8125rem;
        margin-top: 0.25rem;
    }
    .roles-table .badge-protected {
        background: #f46a6a;
        color: #fff !important;
        font-weight: 500;
        font-size: 0.7rem;
        vertical-align: middle;
    }
    .roles-table .role-actions {
        white-space: nowrap;
    }
    .roles-table .role-actions .btn + .btn,
    .roles-table .role-actions form {
        margin-left: 0.35rem;
    }
</style>
@endpush

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-dark">Roles & Permissions</h4>
                <p class="text-muted mb-0">Manage staff portal roles and web user roles separately.</p>
            </div>
            @can('roles.create')
                <a href="{{ route('admin.roles.create', ['guard' => $guard]) }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create Role
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="roles-tabs" role="tablist">
            <a
                class="roles-tab {{ $guard === 'admin' ? 'active' : '' }}"
                href="{{ route('admin.roles.index', ['guard' => 'admin']) }}"
                role="tab"
                aria-selected="{{ $guard === 'admin' ? 'true' : 'false' }}"
            >
                <i class="mdi mdi-file-document-outline"></i>
                Staff portal
            </a>
            <a
                class="roles-tab {{ $guard === 'web' ? 'active' : '' }}"
                href="{{ route('admin.roles.index', ['guard' => 'web']) }}"
                role="tab"
                aria-selected="{{ $guard === 'web' ? 'true' : 'false' }}"
            >
                <i class="mdi mdi-help-circle-outline"></i>
                Web users
            </a>
        </div>

        <div class="card roles-card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0">{{ $guard === 'admin' ? 'Staff roles' : 'Web roles' }}</h5>
                <small class="text-muted">
                    {{ $guard === 'admin' ? 'Controls who can access /portal modules' : 'Assigned to customers and merchants on the website' }}
                </small>
            </div>
            <div class="table-responsive p-3">
                <table class="table table-hover align-middle mb-0 roles-table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Permissions</th>
                            <th>Users</th>
                            @if ($guard === 'web')
                                <th>Affiliate bonus</th>
                            @endif
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            @php
                                $isSuperAdmin = $role->guard_name === \App\Support\AdminPermissions::GUARD
                                    && in_array($role->name, [\App\Support\AdminPermissions::SUPER_ADMIN_ROLE, 'super_admin'], true);
                                $label = $role->guard_name === 'web'
                                    ? \App\Support\UserPermissions::roleLabel($role->name)
                                    : \App\Support\AdminPermissions::roleLabel($role->name);
                                $description = $role->guard_name === 'web'
                                    ? (\App\Support\UserPermissions::roleDescriptions()[$role->name] ?? null)
                                    : (\App\Support\AdminPermissions::roleDescriptions()[$role->name] ?? null);
                            @endphp
                            <tr>
                                <td>
                                    <div class="role-name">{{ $label }}</div>
                                    <div class="small">
                                        <code class="role-slug">{{ $role->name }}</code>
                                        @if ($isSuperAdmin)
                                            <span class="badge badge-protected ms-1">Protected</span>
                                        @endif
                                    </div>
                                    @if ($description)
                                        <div class="role-desc">{{ $description }}</div>
                                    @endif
                                </td>
                                <td>{{ $role->permissions_count }}</td>
                                <td>{{ $role->users_count }}</td>
                                @if ($guard === 'web')
                                    <td>
                                        @php $bonus = (float) ($role->affiliate_bonus_percentage ?? 0); @endphp
                                        {{ $bonus > 0 ? '+'.rtrim(rtrim(number_format($bonus, 2, '.', ''), '0'), '.').'%' : '—' }}
                                    </td>
                                @endif
                                <td class="text-end role-actions">
                                    @can('roles.update')
                                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan
                                    @can('roles.delete')
                                        @unless ($isSuperAdmin)
                                            <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this role?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" @if ($role->users_count > 0) disabled title="Reassign users first" @endif>Delete</button>
                                            </form>
                                        @endunless
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $guard === 'web' ? 5 : 4 }}" class="text-center text-muted py-4">
                                    No roles found. Run <code>php artisan db:seed --class=RolePermissionSeeder</code>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
