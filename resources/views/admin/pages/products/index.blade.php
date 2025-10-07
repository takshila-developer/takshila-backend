@extends('admin.layouts.app')


@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4"><span class="text-muted fw-light"></span> All Users</h4>
        <!-- Create Button -->
        <div class="mb-3">
            <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                <i class="bx bx-plus"></i> Create Product
            </a>
        </div>
        <div class="card">
            <h5 class="card-header">Users</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="productsTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Image</th>
                            <th>Price ($)</th>
                            <th>Active</th>
                            <th>Community Uploaded</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>


            </div>
        </div>
    </div>

    <!-- Product Details Modal -->
    <div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="productModalLabel">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Name:</strong> <span id="productName"></span></p>
                    <p><strong>Price:</strong> <span id="productPrice"></span></p>
                    <p><strong>Meta Data:</strong></p>
                    <pre id="productMetaData"></pre>
                    <p><strong>Images:</strong></p>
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
                ordering: false, // 🔒 disables sorting globally
                ajax: "{{ url('/admin/products') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'name',
                        name: 'name'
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
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            // Toggle Active Status
            $(document).on('click', '.toggle-active', function() {
                let button = $(this);
                let productId = button.data('id');

                $.post("{{ url('/admin/products/toggle-active') }}", {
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

                $.post("{{ url('/admin/products/toggle-community') }}", {
                    id: productId,
                    _token: "{{ csrf_token() }}"
                }, function() {
                    table.ajax.reload();
                });
            });

            // Show Product Details
            $(document).on('click', '.view-details', function() {
                let productId = $(this).data('id');

                $.get("{{ url('/admin/products/details') }}/" + productId, function(product) {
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

                    let imagesHtml = '';
                    let images = product.images ? JSON.parse(product.images) : {};
                    for (let key in images) {
                        imagesHtml +=
                            `<img src="{{ asset('/') }}${images[key]}" width="100" class="m-2">`;
                    }
                    $('#productImages').html(imagesHtml);

                    $('#productModal').modal('show');
                });
            });

            // Delete Product
            $(document).on('click', '.delete-product', function() {
                let productId = $(this).data('id');
                if (confirm("Are you sure you want to delete this product?")) {
                    $.ajax({
                        url: "{{ url('/admin/products/delete') }}/" + productId,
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
@endsection
