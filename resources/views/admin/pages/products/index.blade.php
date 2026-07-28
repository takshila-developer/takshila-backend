@extends('admin.layouts.app')


@section('content')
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
                                            <th>Active</th>
                            <th>Community Uploaded</th>
                            <th>AI Model</th>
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
                    <p class="text-dark"><strong>Price:</strong> <span id="productPrice"></span></p>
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
            var table = $('#productsTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                order: [
                    [1, 'desc']
                ], // Order by ID (second column) descending (latest first)
                ajax: "{{ url('/portal/products') }}",
                drawCallback: function() {
                    // Reset select all checkbox when table redraws
                    $('#selectAll').prop('checked', false);
                    $('#bulkDeleteBtn').hide();
                },
                columns: [{
                        data: 'checkbox',
                        name: 'checkbox',
                        orderable: false,
                        searchable: false,
                        width: '50px'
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
                        data: 'is_active',
                        name: 'is_active',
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
                        data: 'generation_model',
                        name: 'generation_model',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        width: '80px'
                    }
                ]
            });

            // Toggle Active Status
            $(document).on('click', '.toggle-active', function() {
                let button = $(this);
                let productId = button.data('id');

                $.post("{{ url('/portal/products/toggle-active') }}", {
                    id: productId,
                    _token: "{{ csrf_token() }}"
                }, function() {
                    table.ajax.reload();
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

                    // Format Meta Data
                    let metaData = JSON.parse(product.meta_data);
                    let metaHtml = "<ul>";
                    for (let key in metaData) {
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
                } else {
                    $('#bulkDeleteBtn').hide();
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
        });
    </script>
@endsection
