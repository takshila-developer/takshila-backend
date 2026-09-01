@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Affiliate Accounts</h4>

        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                @can('affiliates.create')
                    <a href="{{ route('admin.affiliates.create') }}" class="btn btn-primary">
                        <i class="mdi mdi-plus"></i> Create Affiliate
                    </a>
                @endcan
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Affiliates</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="affiliatesTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Slug</th>
                            <th>Share link</th>
                            <th>Status</th>
                            <th>Commission</th>
                            <th>Balances</th>
                            <th>Lifetime sales</th>
                            <th>Created</th>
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
            var table = $('#affiliatesTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                order: [[0, 'desc']],
                ajax: "{{ route('admin.affiliates.index') }}",
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'user_label', name: 'user_label', orderable: false, searchable: true },
                    { data: 'slug', name: 'slug' },
                    { data: 'share_link', name: 'slug', orderable: false, searchable: false },
                    { data: 'status_label', name: 'status', orderable: false, searchable: false },
                    { data: 'commission_label', name: 'default_commission_value', orderable: false, searchable: false },
                    { data: 'balances', name: 'balance_pending', orderable: false, searchable: false },
                    { data: 'lifetime_sales', name: 'lifetime_sales' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $(document).on('click', '.delete-affiliate', function() {
                let accountId = $(this).data('id');
                if (confirm('Delete this affiliate account? The user will lose affiliate access.')) {
                    $.ajax({
                        url: "{{ url('/portal/affiliates') }}/" + accountId,
                        type: 'DELETE',
                        data: { _token: "{{ csrf_token() }}" },
                        success: function() {
                            table.ajax.reload();
                            toastr.success('Affiliate account deleted.');
                        },
                        error: function() {
                            toastr.error('Error deleting affiliate account.');
                        }
                    });
                }
            });
        });
    </script>
@endsection
