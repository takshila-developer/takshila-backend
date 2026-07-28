@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold py-3 mb-0 text-dark">Users</h4>
            @can('users.create')
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create User
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif
        <div id="usersFlash" class="alert d-none" role="alert"></div>

        <div class="card">
            <div class="table-responsive text-nowrap p-3">
                <table id="usersTable" class="table table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Avatar</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Roles</th>
                            <th>Artisan</th>
                            <th>Verified</th>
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
    $(document).ready(function () {
        function showFlash(type, message) {
            var $el = $('#usersFlash');
            $el.removeClass('d-none alert-success alert-danger')
                .addClass(type === 'success' ? 'alert-success' : 'alert-danger')
                .text(message);
        }

        var table = $('#usersTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            order: [[0, 'desc']],
            ajax: "{{ route('admin.users.index') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'avatar', name: 'avatar', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'username', name: 'username' },
                { data: 'email', name: 'email' },
                { data: 'roles', name: 'roles', orderable: false, searchable: false },
                { data: 'artisan', name: 'is_artisan', orderable: true, searchable: false },
                { data: 'email_verified', name: 'email_verified_at', orderable: true, searchable: false },
                { data: 'status', name: 'active', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        $(document).on('click', '.toggle-status', function () {
            var userId = $(this).data('id');
            $.post("{{ route('admin.users.toggle-status') }}", {
                id: userId,
                _token: "{{ csrf_token() }}"
            })
            .done(function () {
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                showFlash('danger', xhr.responseJSON?.message || 'Unable to update status.');
            });
        });

        $(document).on('click', '.delete-user', function () {
            var userId = $(this).data('id');
            if (!confirm('Delete this user? This cannot be undone.')) {
                return;
            }

            $.ajax({
                url: "{{ url('/portal/users') }}/" + userId,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" }
            })
            .done(function (res) {
                showFlash('success', res.message || 'User deleted.');
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                showFlash('danger', xhr.responseJSON?.message || 'Unable to delete user.');
            });
        });
    });
</script>
@endsection
