@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="fw-bold mb-1 text-dark">Order Items</h4>
                <p class="text-muted mb-0">Primary Order ID: {{ $order->order_number }}</p>
            </div>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-primary">
                <i class="fas fa-arrow-left me-1"></i> Back to Orders
            </a>
        </div>

        <div class="card">
            <h5 class="card-header">Items for {{ $order->order_number }}</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="orderItemsTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Order Item ID</th>
                            <th>Product</th>
                            <th>Product Owner</th>
                            <th>Current Stage</th>
                            <th>Workflow</th>
                            <th>Amount ($)</th>
                            <th>Commission ($)</th>
                            <th>Royalties ($)</th>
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
        $(function() {
            $('#orderItemsTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.orders.items', $order->id) }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'order_item_id',
                        name: 'order_item_id',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'product_name',
                        name: 'product_name',
                        orderable: false
                    },
                    {
                        data: 'product_owner',
                        name: 'product_owner',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'current_stage',
                        name: 'current_stage',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'tracking_pipeline',
                        name: 'tracking_pipeline',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'amount',
                        name: 'amount',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'commission',
                        name: 'commission',
                        render: data => '$' + data
                    },
                    {
                        data: 'royalties',
                        name: 'royalties',
                        render: data => '$' + data
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });
        });
    </script>
@endsection
