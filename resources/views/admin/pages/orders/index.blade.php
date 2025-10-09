@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4">All Orders</h4>

        <div class="card">
            <h5 class="card-header">Orders</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="ordersTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Order No</th>
                            <th>Product Owner</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Amount ($)</th>
                            <th>Commission ($)</th>
                            <th>Royalties ($)</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>

            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderModal" tabindex="-1" aria-labelledby="orderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-white">Order & Product Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h5 class="text-white">Product Owner</h5>
                    <p><strong>Name:</strong> <span id="productOwnerName"></span></p>
                    <p><strong>Email:</strong> <span id="productOwnerEmail"></span></p>
                    <hr class="border-secondary">

                    <h5 class="text-white">Customer</h5>
                    <p id="orderCustomer"></p>
                    <p><strong>Email:</strong> <span id="orderEmail"></span></p>

                    <h5 class="text-white mt-4">Shipping Address</h5>
                    <ul id="orderShipping" class="text-white"></ul>

                    <h5 class="text-white mt-4">Billing Address</h5>
                    <ul id="orderBilling" class="text-white"></ul>

                    <hr class="border-secondary">

                    <h5 class="text-white">Attachments</h5>
                    <div id="orderAttachments" class="d-flex gap-2 flex-wrap mb-3"></div>

                    <hr class="border-secondary">


                    <h5 class="text-white">Product</h5>
                    <p><strong>Name:</strong> <span id="productName"></span></p>
                    <p><strong>Price:</strong> <span id="productPrice"></span></p>

                    <h6 class="text-white mt-4">Product Owner</h6>
                    <p><strong>Name:</strong> <span id="productOwnerName"></span></p>
                    <p><strong>Email:</strong> <span id="productOwnerEmail"></span></p>

                    <h6 class="text-white">Meta Data</h6>
                    <ul id="productMetaData" class="text-white"></ul>

                    <h6 class="text-white">Images</h6>
                    <div id="productImages" class="d-flex gap-2 flex-wrap"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(function() {
            let table = $('#ordersTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.orders.index') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'order_number',
                        name: 'order_number'
                    },
                    {
                        data: 'product_owner',
                        name: 'product_owner',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'customer',
                        name: 'customer'
                    },
                    {
                        data: 'product',
                        name: 'product'
                    },
                    {
                        data: 'amount',
                        name: 'amount',
                        render: function(data) {
                            return '$' + data;
                        }
                    },
                    {
                        data: 'commission',
                        name: 'commission',
                        render: function(data) {
                            return '$' + data;
                        }
                    },
                    {
                        data: 'royalties',
                        name: 'royalties',
                        render: function(data) {
                            return '$' + data;
                        }
                    },
                    {
                        data: 'payment_status',
                        name: 'payment_status'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            $(document).on('click', '.view-details', function() {
                const id = $(this).data('id');

                $.get("/admin/orders/" + id, function(res) {
                    let o = res.order;
                    let customer = res.customer;
                    let shipping = res.shipping;
                    let billing = res.billing;
                    let p = res.product;

                    $('#orderCustomer').text((customer.firstName ?? '') + ' ' + (customer
                        .lastName ?? ''));
                    $('#orderEmail').text(customer.email ?? '');

                    // Shipping Address (key + value)
                    let shippingHTML = '';
                    if (shipping) {
                        for (let key in shipping) {
                            if (shipping[key]) {
                                shippingHTML +=
                                    `<li><strong>${key}:</strong> ${shipping[key]}</li>`;
                            }
                        }
                    }
                    if (!shippingHTML) shippingHTML = '<li>N/A</li>';
                    $('#orderShipping').html(shippingHTML);

                    // Billing Address (key + value)
                    let billingHTML = '';
                    if (billing) {
                        for (let key in billing) {
                            if (billing[key]) {
                                billingHTML += `<li><strong>${key}:</strong> ${billing[key]}</li>`;
                            }
                        }
                    }
                    if (!billingHTML) billingHTML = '<li>N/A</li>';
                    $('#orderBilling').html(billingHTML);

                    // Attachments (backend already provides full URLs)
                    let attachmentHTML = '';
                    if (res.attachments?.length) {
                        res.attachments.forEach(fileUrl => {
                            attachmentHTML +=
                                `<img src="${fileUrl}" width="120" class="rounded" alt="Attachment">`;
                        });
                    } else {
                        attachmentHTML = 'No attachments';
                    }
                    $('#orderAttachments').html(attachmentHTML);

                    // Product
                    $('#productName').text(o.product?.name ?? 'N/A');
                    $('#productPrice').text('$' + o.amount);

                    let metaHTML = '';
                    for (let key in p.meta_data) {
                        metaHTML +=
                            `<li><strong>${key}:</strong> ${p.meta_data[key] ?? 'N/A'}</li>`;
                    }
                    $('#productMetaData').html(metaHTML);

                    // Product Images (backend already provides full URLs)
                    let imageHTML = '';
                    for (let key in p.images) {
                        imageHTML +=
                            `<img src="${p.images[key]}" width="120" class="rounded" alt="Product Image">`;
                    }
                    $('#productImages').html(imageHTML || 'No images available');

                    // Product Owner
                    if (res.product_owner) {
                        $('#productOwnerName').text(res.product_owner.name ?? '');
                        $('#productOwnerEmail').text(res.product_owner.email ?? '');
                    } else {
                        $('#productOwnerName').text('N/A');
                        $('#productOwnerEmail').text('N/A');
                    }
                    $('#orderModal').modal('show');
                });
            });
        });
    </script>
@endsection
