@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">All Users</h4>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif

        <div class="mb-3 d-flex justify-content-between align-items-center">
            @can('users.create')
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create User
                </a>
            @endcan
        </div>

        <div class="card">
            <h5 class="card-header">Users</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="usersTable" class="table nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Roles</th>
                            <th>Total Products</th>
                            <th>Email Verified</th>
                            <th>Avatar</th>
                            <th>Google ID</th>
                            <th>Facebook ID</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            var table = $('#usersTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                order: [[0, 'desc']],
                ajax: "{{ route('admin.users.index') }}",
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'name', name: 'name' },
                    { data: 'email', name: 'email' },
                    { data: 'roles', name: 'roles', orderable: false, searchable: false },
                    { data: 'total_products', name: 'total_products', orderable: true, searchable: false },
                    { data: 'email_verified', name: 'email_verified', orderable: true, searchable: false },
                    { data: 'avatar', name: 'avatar', orderable: false, searchable: false },
                    { data: 'google_id', name: 'google_id' },
                    { data: 'facebook_id', name: 'facebook_id' },
                    { data: 'status', name: 'status', orderable: false, searchable: false },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $(document).on('click', '.toggle-status', function() {
                var button = $(this);
                var userId = button.data('id');

                $.post("{{ route('admin.users.toggle-status') }}", {
                    id: userId,
                    _token: "{{ csrf_token() }}"
                }, function() {
                    table.ajax.reload(null, false);
                });
            });

            $(document).on('click', '.delete-user', function() {
                var userId = $(this).data('id');
                if (confirm("Are you sure you want to delete this user?")) {
                    $.ajax({
                        url: "{{ url('/admin/users/delete') }}/" + userId,
                        type: "DELETE",
                        data: { _token: "{{ csrf_token() }}" },
                        success: function() {
                            table.ajax.reload(null, false);
                        }
                    });
                }
            });
        });
    </script>
@endsection
