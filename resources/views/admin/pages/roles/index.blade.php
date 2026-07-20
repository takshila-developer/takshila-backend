@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Roles & Permissions</h4>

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

        <div class="mb-3 d-flex justify-content-between align-items-center">
            @can('roles.create')
                <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create Role
                </a>
            @endcan
        </div>

        <div class="card">
            <h5 class="card-header">Roles</h5>
            <div class="table-responsive text-nowrap p-3">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Guard</th>
                            <th>Permissions</th>
                            <th>Users</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr>
                                <td>
                                    <strong>{{ $role->name }}</strong>
                                    @if ($role->guard_name === \App\Support\AdminPermissions::GUARD && $role->name === \App\Support\AdminPermissions::SUPER_ADMIN_ROLE)
                                        <span class="badge bg-danger">Protected</span>
                                    @endif
                                    @if ($role->guard_name === \App\Support\UserPermissions::GUARD)
                                        <span class="badge bg-info">User</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $role->guard_name === 'admin' ? 'dark' : 'secondary' }}">{{ $role->guard_name }}</span>
                                </td>
                                <td>{{ $role->permissions_count }}</td>
                                <td>{{ $role->users_count }}</td>
                                <td>
                                    @can('roles.update')
                                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan
                                    @can('roles.delete')
                                        @if (! ($role->guard_name === \App\Support\AdminPermissions::GUARD && $role->name === \App\Support\AdminPermissions::SUPER_ADMIN_ROLE))
                                            <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this role?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No roles found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
