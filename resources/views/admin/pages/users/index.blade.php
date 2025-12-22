@extends('admin.layouts.app')


@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 border-bottom"><span class="text-dark fw-light"></span> All Users</h4>

        <div class="">
            <!-- <h5 class="card-header">Users</h5> -->
            <div class="table-responsive text-nowrap p-3">
                <table id="usersTable" class="table table-users table-bordered p-1">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Total Products</th>
                            <th>Email Verified</th>
                            <th>Avatar</th>
                            <th>Google ID</th>
                            <th>Facebook ID</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>


            </div>
        </div>
    </div>
@endsection


@section('script')
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            var table = $('#usersTable').DataTable({
                processing: true,
                serverSide: true,
                order: [[0, 'desc']], // Order by ID descending (latest first)
                ajax: "{{ url('/admin/users') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'email',
                        name: 'email'
                    },
                    {
                        data: 'total_products',
                        name: 'total_products',
                        orderable: true,
                        searchable: false
                    },
                    {
                        data: 'email_verified',
                        name: 'email_verified',
                        orderable: true,
                        searchable: false
                    },
                    {
                        data: 'avatar',
                        name: 'avatar',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'google_id',
                        name: 'google_id'
                    },
                    {
                        data: 'facebook_id',
                        name: 'facebook_id'
                    },
                    {
                        data: 'status',
                        name: 'status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            // Toggle Status
            $(document).on('click', '.toggle-status', function() {
                let button = $(this);
                let userId = button.data('id');

                $.post("{{ url('/admin/users/toggle-status') }}", {
                    id: userId,
                    _token: "{{ csrf_token() }}"
                }, function(response) {
                    table.ajax.reload();
                });
            });

            // Delete User
            $(document).on('click', '.delete-user', function() {
                let userId = $(this).data('id');
                if (confirm("Are you sure you want to delete this user?")) {
                    $.ajax({
                        url: "{{ url('/admin/users/delete') }}/" + userId,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function() {
                            table.ajax.reload();
                        }
                    });
                }
            });
        });
    </script>
    <script>
        $(document).ready(function() {
            // Toggle User Status
            $('.toggle-status').click(function() {
                let button = $(this);
                let userId = button.data('id');

                $.post("{{ url('/admin/users/toggle-status') }}", {
                    id: userId,
                    _token: "{{ csrf_token() }}"
                }, function(response) {
                    if (response.status) {
                        button.text('Active').removeClass('btn-danger').addClass('btn-success');
                    } else {
                        button.text('Inactive').removeClass('btn-success').addClass('btn-danger');
                    }
                });
            });

            // Delete User
            $('.delete-user').click(function() {
                let userId = $(this).data('id');
                if (confirm("Are you sure you want to delete this user?")) {
                    $.ajax({
                        url: "{{ url('/admin/users/delete') }}/" + userId,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function() {
                            $("#user-" + userId).fadeOut();
                        }
                    });
                }
            });
        });
    </script>
@endsection
