@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Admins</h4>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif

                        <div class="mb-3 d-flex justify-content-between align-items-center">
            @can('admins.create')
            <a href="{{ route('admin.admins.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus"></i> Create Admin
            </a>
            @endcan
        </div>

        <div class="card">
            <h5 class="card-header">All Admins</h5>
            <div class="table-responsive text-nowrap p-3">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Roles</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($admins as $adminUser)
                            <tr>
                                <td>{{ $adminUser->id }}</td>
                                <td>{{ $adminUser->name }}</td>
                                <td>{{ $adminUser->email }}</td>
                                <td>
                                    @forelse ($adminUser->roles as $role)
                                        <span class="badge bg-primary" title="{{ $role->name }}">{{ \App\Support\AdminPermissions::roleLabel($role->name) }}</span>
                                    @empty
                                        <span class="text-muted">No roles</span>
                                    @endforelse
                                </td>
                                <td>
                                    @if ($adminUser->active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    @can('admins.update')
                                    <a href="{{ route('admin.admins.edit', $adminUser) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">No admins found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-3">
                    {{ $admins->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
