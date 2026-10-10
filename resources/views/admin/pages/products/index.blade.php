@extends('admin.layouts.app')

@push('styles')
    <style>
        #productsTable tbody tr.clickable-row { cursor: pointer; }
        #productsTable tbody tr.clickable-row:hover { background-color: rgba(85, 110, 230, 0.06); }
    </style>
@endpush

@section('content')
    @include('admin.partials.list-filter-assets')

    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light"></span> All Products</h4>
        <!-- Action Buttons -->
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                    <i class="bx bx-plus"></i> Create Product
                </a>
                <button type="button" id="bulkDeleteBtn" class="btn btn-danger" style="display: none;">
                    <i class="bx bx-trash"></i> Delete Selected
                </button>
                <button type="button" id="bulkRemoveCommunityBtn" class="btn btn-warning" style="display: none;">
                    <i class="bx bx-user-x"></i> Remove from Community
                </button>
            </div>
        </div>

        @php $statsMax = max(1, $stats['total'], $stats['active'], $stats['community'], $stats['certification'], $stats['new_this_month']); @endphp
        <div class="row mb-2">
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-package-variant mdi-36px text-primary mr-3"></i>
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
                            <i class="mdi mdi-check-circle mdi-36px text-success mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Active</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['active']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: {{ min(100, ($stats['active'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-account-group mdi-36px text-info mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Community</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['community']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-info" style="width: {{ min(100, ($stats['community'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-certificate mdi-36px text-warning mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Certification</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['certification']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: {{ min(100, ($stats['certification'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-calendar-plus mdi-36px text-danger mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">New This Month</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['new_this_month']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-danger" style="width: {{ min(100, ($stats['new_this_month'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3" id="productsFilters">
            <div class="card-body py-3">
                <div class="admin-filters-inline">
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterActive">Status</label>
                        <select id="filterActive" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterCommunity">Community</label>
                        <select id="filterCommunity" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterCertification">Certification</label>
                        <select id="filterCertification" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterCategory">Category</label>
                        <select id="filterCategory" class="form-control form-control-sm">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-filter-item" style="min-width: 150px;">
                        <label class="form-label mb-1 small text-muted" for="filterAiModel">AI Model</label>
                        <select id="filterAiModel" class="form-control form-control-sm">
                            <option value="">All models</option>
                            <option value="none">No AI model</option>
                            @foreach ($aiModels as $aiModel)
                                <option value="{{ $aiModel->id }}">
                                    {{ $aiModel->provider?->name ? $aiModel->provider->name.' · ' : '' }}{{ $aiModel->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @include('admin.partials.list-filter-dates')
                    <div class="admin-filter-actions">
                        <button type="button" id="resetFilters" class="btn btn-sm btn-light">Reset</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Products</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="productsTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>
                                <input type="checkbox" id="selectAll" title="Select All">
                            </th>
                            <th>#</th>
                            <th>Designer name</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Image</th>
                            <th>Price ($)</th>
                            <th>Commission ($)</th>
                            <th>Community</th>
                            <th>Certification</th>
                            <th>AI Model</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>


            </div>
        </div>
    </div>

    <!-- Product Details Modal -->
    <div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-white text-dark">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-dark" id="productModalLabel">Product Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-dark mb-1"><strong>Name:</strong> <span id="productName"></span></p>
                    <p class="text-dark mb-1"><strong>Price:</strong> <span id="productPrice"></span></p>
                    <p class="text-dark mb-1"><strong>Designer commission:</strong> <span id="productCommission"></span></p>
                    <p class="text-dark mb-1"><strong>Royalties:</strong> <span id="productRoyalties"></span></p>
                    <p class="text-dark"><strong>Designer pay:</strong> <span id="productDesignerPay"></span>
                        <small class="text-muted">(commission + royalties)</small>
                    </p>
                    <hr class="border-secondary">
                    <p class="text-dark"><strong>Meta Data:</strong></p>
                    <div id="productMetaData" class="text-dark text-capitalize"></div>
                    <hr class="border-secondary">
                    <p class="text-dark"><strong>Images:</strong></p>
                    <div id="productImages"></div>
                </div>
            </div>
        </div>
    </div>
@endsection


@section('script')
    <script>
        $(document).ready(function() {
            var dateControls = AdminListFilters.initDateControls({
                rangeSelector: '#filterDateRange',
                onChange: function () { table.ajax.reload(); }
            });

            function filters() {
                return Object.assign({
                    is_active: $('#filterActive').val(),
                    is_community: $('#filterCommunity').val(),
                    is_certification: $('#filterCertification').val(),
                    category_id: $('#filterCategory').val(),
                    ai_model_id: $('#filterAiModel').val(),
                }, dateControls.getDates());
            }

            var table = $('#productsTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                order: [
                    [1, 'desc']
                ], // Order by ID (second column) descending (latest first)
                ajax: {
                    url: "{{ url('/portal/products') }}",
                    data: function(d) {
                        Object.assign(d, filters());
                    }
                },
                drawCallback: function() {
                    // Reset select all checkbox when table redraws
                    $('#selectAll').prop('checked', false);
                    $('#bulkDeleteBtn').hide();
                    $('#bulkRemoveCommunityBtn').hide();
                },
                createdRow: function(row, data) {
                    $(row).addClass('clickable-row').attr('data-href', "{{ url('/portal/products') }}/" + data.id);
                },
                columns: [{
                        data: 'checkbox',
                        name: 'checkbox',
                        orderable: false,
                        searchable: false,
                        width: '50px',
                        className: 'no-row-nav'
                    },
                    {
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'creator_name',
                        name: 'creator_name'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'category_label',
                        name: 'category_label',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'images',
                        name: 'images',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'price',
                        name: 'price'
                    },
                    {
                        data: 'designer_commission',
                        name: 'designer_commission',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'is_community_uploaded',
                        name: 'is_community_uploaded',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'is_certification',
                        name: 'is_certification',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'generation_model',
                        name: 'generation_model',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'status',
                        name: 'is_active',
                        orderable: false,
                        searchable: false,
                        className: 'no-row-nav'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-center no-row-nav',
                        width: '80px'
                    }
                ]
            });

            $('#productsFilters').on('change', 'select', function () {
                table.ajax.reload();
            });

            $('#resetFilters').on('click', function() {
                $('#filterActive, #filterCommunity, #filterCertification, #filterCategory, #filterAiModel').val('');
                dateControls.reset();
                table.ajax.reload();
            });

            // Navigate to the product details page when a row is clicked
            $(document).on('click', '#productsTable tbody tr.clickable-row', function(e) {
                if ($(e.target).closest('a, button, input, label, .no-row-nav').length) {
                    return;
                }
                window.location = $(this).data('href');
            });

            // Toggle Active Status
            $(document).on('change', '.toggle-active', function() {
                var $input = $(this);
                var productId = $input.data('id');
                var previous = ! $input.prop('checked');

                $.post("{{ url('/portal/products/toggle-active') }}", {
                    id: productId,
                    _token: "{{ csrf_token() }}"
                })
                .done(function() {
                    table.ajax.reload(null, false);
                })
                .fail(function() {
                    $input.prop('checked', previous);
                });
            });

            // Toggle Community Uploaded Status
            $(document).on('click', '.toggle-community', function() {
                let button = $(this);
                let productId = button.data('id');

                $.post("{{ url('/portal/products/toggle-community') }}", {
                    id: productId,
                    _token: "{{ csrf_token() }}"
                }, function() {
                    table.ajax.reload();
                });
            });

            // Show Product Details
            $(document).on('click', '.view-details', function() {
                let productId = $(this).data('id');

                $.get("{{ url('/portal/products/details') }}/" + productId, function(product) {
                    $('#productName').text(product.name);
                    $('#productPrice').text('$' + product.price);

                    var pay = product.designer_pay || {};
                    $('#productCommission').text('$' + Number(pay.commission || 0).toFixed(2));
                    $('#productRoyalties').text('$' + Number(pay.royalties || 0).toFixed(2));
                    $('#productDesignerPay').text('$' + Number(pay.designer_pay || 0).toFixed(2));

                    // Format Meta Data
                    let metaData = typeof product.meta_data === 'string'
                        ? JSON.parse(product.meta_data || '{}')
                        : (product.meta_data || {});
                    let metaHtml = "<ul>";
                    for (let key in metaData) {
                        if (key === 'commission' || key === 'royalties') {
                            continue;
                        }
                        metaHtml +=
                            `<li><strong>${key}:</strong> ${metaData[key] ? metaData[key] : 'N/A'}</li>`;
                    }
                    metaHtml += "</ul>";
                    $('#productMetaData').html(metaHtml);

                    // Display images using converted URLs from backend
                    let imagesHtml = '';
                    if (product.image_urls) {
                        for (let key in product.image_urls) {
                            imagesHtml +=
                                `<img src="${product.image_urls[key]}" width="100" class="m-2" alt="Product Image">`;
                        }
                    }
                    $('#productImages').html(imagesHtml || 'No images available');

                    $('#productModal').modal('show');
                });
            });

            // Delete Product
            $(document).on('click', '.delete-product', function() {
                let productId = $(this).data('id');
                if (confirm("Are you sure you want to delete this product?")) {
                    $.ajax({
                        url: "{{ url('/portal/products/delete') }}/" + productId,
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

            // Select All Checkbox
            $('#selectAll').on('click', function() {
                $('.product-checkbox').prop('checked', this.checked);
                toggleBulkDeleteButton();
            });

            // Individual Checkbox Change
            $(document).on('change', '.product-checkbox', function() {
                if ($('.product-checkbox').length === $('.product-checkbox:checked').length) {
                    $('#selectAll').prop('checked', true);
                } else {
                    $('#selectAll').prop('checked', false);
                }
                toggleBulkDeleteButton();
            });

            // Toggle Bulk Delete Button
            function toggleBulkDeleteButton() {
                if ($('.product-checkbox:checked').length > 0) {
                    $('#bulkDeleteBtn').show();
                    $('#bulkRemoveCommunityBtn').show();
                } else {
                    $('#bulkDeleteBtn').hide();
                    $('#bulkRemoveCommunityBtn').hide();
                }
            }

            // Bulk Delete
            $('#bulkDeleteBtn').on('click', function() {
                let selectedIds = [];
                $('.product-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });

                if (selectedIds.length === 0) {
                    alert('Please select at least one product to delete.');
                    return;
                }

                if (confirm('Are you sure you want to delete ' + selectedIds.length +
                        ' selected product(s)?')) {
                    $.ajax({
                        url: "{{ route('admin.products.bulk-delete') }}",
                        type: "POST",
                        data: {
                            ids: selectedIds,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                alert(response.message || response.deleted_count +
                                    ' product(s) deleted successfully.');
                                table.ajax.reload();
                                $('#selectAll').prop('checked', false);
                                $('#bulkDeleteBtn').hide();
                            } else {
                                alert('Error deleting products. Please try again.');
                            }
                        },
                        error: function(xhr) {
                            let errorMsg = 'Error deleting products.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            alert(errorMsg);
                        }
                    });
                }
            });

            // Bulk Remove from Community
            $('#bulkRemoveCommunityBtn').on('click', function() {
                let selectedIds = [];
                $('.product-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });

                if (selectedIds.length === 0) {
                    alert('Please select at least one product.');
                    return;
                }

                if (confirm('Remove ' + selectedIds.length +
                        ' selected product(s) from the community? The product(s) will remain active.')) {
                    $.ajax({
                        url: "{{ route('admin.products.bulk-remove-community') }}",
                        type: "POST",
                        data: {
                            ids: selectedIds,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                alert(response.message || response.updated_count +
                                    ' product(s) removed from community.');
                                table.ajax.reload();
                                $('#selectAll').prop('checked', false);
                                $('#bulkRemoveCommunityBtn').hide();
                            } else {
                                alert('Error updating products. Please try again.');
                            }
                        },
                        error: function(xhr) {
                            let errorMsg = 'Error updating products.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            alert(errorMsg);
                        }
                    });
                }
            });
        });
    </script>
@endsection
