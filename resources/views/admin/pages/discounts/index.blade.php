@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">All Discounts</h4>

        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                @can('discounts.create')
                    <a href="{{ route('admin.discounts.create') }}" class="btn btn-primary">
                        <i class="mdi mdi-plus"></i> Create Discount
                    </a>
                @endcan
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Promo &amp; Affiliate Codes</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="discountsTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Kind</th>
                            <th>Owner</th>
                            <th>Discount</th>
                            <th>Scope</th>
                            <th>Status</th>
                            <th>Used</th>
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
            var table = $('#discountsTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                order: [[0, 'desc']],
                ajax: "{{ route('admin.discounts.index') }}",
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'code', name: 'code' },
                    { data: 'name', name: 'name' },
                    { data: 'kind_label', name: 'kind', orderable: false, searchable: false },
                    { data: 'owner_label', name: 'owner.name', orderable: false, searchable: false },
                    { data: 'discount_label', name: 'discount_value', orderable: false, searchable: false },
                    { data: 'scope', name: 'scope' },
                    { data: 'status_label', name: 'status', orderable: false, searchable: false },
                    { data: 'used_count', name: 'used_count' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $(document).on('click', '.delete-discount', function() {
                let discountId = $(this).data('id');
                if (confirm('Are you sure you want to delete this discount?')) {
                    $.ajax({
                        url: "{{ url('/portal/discounts') }}/" + discountId,
                        type: 'DELETE',
                        data: { _token: "{{ csrf_token() }}" },
                        success: function() {
                            table.ajax.reload();
                            toastr.success('Discount deleted successfully!');
                        },
                        error: function() {
                            toastr.error('Error deleting discount. Please try again.');
                        }
                    });
                }
            });
        });
    </script>
@endsection
