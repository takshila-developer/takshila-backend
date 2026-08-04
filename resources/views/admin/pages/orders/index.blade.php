@extends('admin.layouts.app')

@section('content')
    @include('admin.partials.list-filter-assets')

    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">All Orders</h4>

        @php $statsMax = max(1, $stats['total'], $stats['pending'], $stats['paid'], $stats['cancelled'], $stats['nft_minted']); @endphp
        <div class="row mb-2">
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-cart mdi-36px text-primary mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Total</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['total']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-primary" style="width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-clock-outline mdi-36px text-warning mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Pending</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['pending']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: {{ min(100, ($stats['pending'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-cash-check mdi-36px text-success mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Paid</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['paid']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: {{ min(100, ($stats['paid'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-cancel mdi-36px text-danger mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Cancelled</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['cancelled']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-danger" style="width: {{ min(100, ($stats['cancelled'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-currency-usd mdi-36px text-success mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Revenue</span>
                                <h3 class="card-title mb-0">${{ number_format($stats['revenue'], 2) }}</h3>
                                <small class="text-muted">Paid / completed</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-ethereum mdi-36px text-info mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">NFT Minted</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['nft_minted']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-info" style="width: {{ min(100, ($stats['nft_minted'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3" id="ordersFilters">
            <div class="card-body py-3">
                <div class="admin-filters-inline">
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterPayment">Payment</label>
                        <select id="filterPayment" class="form-control form-control-sm">
                            <option value="">All statuses</option>
                            @foreach ($paymentStatuses as $status)
                                <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterNft">NFT</label>
                        <select id="filterNft" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Minted</option>
                            <option value="0">Not minted</option>
                        </select>
                    </div>
                    <div class="admin-filter-item" style="min-width: 200px; flex: 1 1 200px;">
                        <label class="form-label mb-1 small text-muted" for="filterCustomer">Customer / Order #</label>
                        <input id="filterCustomer" type="text" class="form-control form-control-sm" placeholder="name, email, or order number" />
                    </div>
                    @include('admin.partials.list-filter-dates')
                    <div class="admin-filter-actions">
                        <button type="button" id="resetFilters" class="btn btn-sm btn-light">Reset</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Orders</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="ordersTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Primary Order ID</th>
                            <th>Customer</th>
                            <th>Customer Email</th>
                            <th>Amount</th>
                            <th>Items</th>
                            <th>Payment</th>
                            <th>NFT</th>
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
        $(function() {
            var dateControls = AdminListFilters.initDateControls({
                rangeSelector: '#filterDateRange',
                onChange: function () { table.ajax.reload(); }
            });

            function filters() {
                return Object.assign({
                    payment_status: $('#filterPayment').val(),
                    nft_minted: $('#filterNft').val(),
                    customer: $('#filterCustomer').val(),
                }, dateControls.getDates());
            }

            var table = $('#ordersTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.orders.index') }}",
                    data: function(d) {
                        Object.assign(d, filters());
                    }
                },
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'primary_order_id',
                        name: 'primary_order_id',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'customer',
                        name: 'customer'
                    },
                    {
                        data: 'customer_email',
                        name: 'customer_email'
                    },
                    {
                        data: 'amount_display',
                        name: 'amount',
                        searchable: false
                    },
                    {
                        data: 'items_count',
                        name: 'items_count'
                    },
                    {
                        data: 'payment_status',
                        name: 'payment_status'
                    },
                    {
                        data: 'nft',
                        name: 'nft_minted',
                        orderable: true,
                        searchable: false
                    },
                    {
                        data: 'created',
                        name: 'created_at'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            $('#ordersFilters').on('change', 'select', function () {
                table.ajax.reload();
            });

            $('#filterCustomer').on('input', AdminListFilters.debounce(function () {
                table.ajax.reload();
            }, 400));

            $('#resetFilters').on('click', function() {
                $('#filterPayment, #filterNft, #filterCustomer').val('');
                dateControls.reset();
                table.ajax.reload();
            });
        });
    </script>
@endsection
