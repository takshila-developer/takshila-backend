@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 border-bottom">All Orders</h4>

        <div class="">
            <!-- <h5 class="card-header">Orders</h5> -->
            <div class="table-responsive text-nowrap p-3">
                <table id="ordersTable" class="table table-users table-bordered">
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

                    <h5 class="text-white">Additional Details</h5>
                    <div id="orderAdditionalDetails" class="mb-3">
                        <p class="text-white-50">No additional details provided</p>
                    </div>

                    <hr class="border-secondary">

                    <h5 class="text-white">Product</h5>
                    <p><strong>Name:</strong> <span id="productName"></span></p>
                    <p><strong>Price:</strong> <span id="productPrice"></span></p>

                    <h6 class="text-white mt-4">Product Owner</h6>
                    <p><strong>Name:</strong> <span id="productOwnerName"></span></p>
                    <p><strong>Email:</strong> <span id="productOwnerEmail"></span></p>

                    <h6 class="text-white">Customization Details</h6>
                    <ul id="productMetaData" class="text-white"></ul>

                    <h6 class="text-white">Product Images</h6>
                    <div id="productImages" class="d-flex gap-2 flex-wrap"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Tracking Modal -->
    <div class="modal fade" id="orderTrackingModal" tabindex="-1" aria-labelledby="orderTrackingModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-white">Order Tracking & Status Management</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-4">
                        <h6 class="text-white mb-3">
                            <strong>Order Number:</strong> <span id="trackingOrderNumber" class="text-white"></span>
                        </h6>
                    </div>

                    <h5 class="text-white mb-3">Update Order Status</h5>
                    <hr class="border-secondary">
                    <div class="mb-4">
                        <label class="form-label text-white mb-2">Select Status to Update:</label>
                        <div class="d-flex gap-2">
                            <div class="flex-grow-1">
                                <select id="statusSelect" class="form-select bg-dark text-white border-secondary" required>
                                    <option value="">-- Select Next Status --</option>
                                    <option value="order_placed">Order Placed</option>
                                    <option value="diamond_sourced">Diamond Sourced</option>
                                    <option value="ring_in_production">Ring In Production</option>
                                    <option value="certification">Certification</option>
                                    <option value="shipping">Shipping</option>
                                    <option value="delivered">Delivered</option>
                                </select>
                            </div>
                            <div style="flex-shrink: 0; align-self: flex-end;">
                                <button type="button" id="updateStatusBtn" class="btn btn-primary"
                                    style="min-width: 150px; height: 38px;">
                                    <i class="bx bx-check me-1"></i> Update Status
                                </button>
                            </div>
                        </div>
                        <small class="text-muted mt-1 d-block">Select the next status to mark this order stage as
                            complete.</small>
                    </div>

                    <hr class="border-secondary">

                    <!-- CAD Submission Section -->
                    <div id="cadSubmissionSection" style="display: none;" class="mb-4">
                        <h5 class="text-white mb-3">Submit CAD Files</h5>
                        <div class="mb-3">
                            <label class="form-label text-white mb-2">Upload CAD Files:</label>
                            <input type="file" id="cadFilesInput"
                                class="form-control bg-dark text-white border-secondary" multiple
                                accept="image/*,.pdf,.zip,.glb,.stl">
                            <small class="text-muted d-block mt-1">You can upload multiple files (Images, PDF, ZIP, GLB,
                                STL). Max
                                10MB per file.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white mb-2">Notes (Optional):</label>
                            <textarea id="cadNotesInput" class="form-control bg-dark text-white border-secondary" rows="3"
                                placeholder="Add any notes about this CAD submission..."></textarea>
                        </div>
                        <button type="button" id="submitCadBtn" class="btn btn-success">
                            <i class="bx bx-upload me-1"></i> Submit CAD Files
                        </button>

                        <!-- Previous Submissions -->
                        <div id="cadSubmissionsHistory" class="mt-4" style="display: none;">
                            <h6 class="text-white mb-3">Submission History</h6>
                            <div id="cadSubmissionsList"></div>
                        </div>
                    </div>

                    <!-- Diamond Sourced Submission Section -->
                    <div id="diamondSourcedSubmissionSection" style="display: none;" class="mb-4">
                        <h5 class="text-white mb-3">Submit Diamond Sourced Content</h5>
                        <div class="mb-3">
                            <label class="form-label text-white mb-2">Content Type:</label>
                            <select id="diamondSourcedContentType"
                                class="form-select bg-dark text-white border-secondary">
                                <option value="text">Text</option>
                                <option value="video">Video</option>
                                <option value="image">Image</option>
                            </select>
                        </div>
                        <div class="mb-3" id="diamondSourcedTextContainer">
                            <label class="form-label text-white mb-2">Text Content:</label>
                            <textarea id="diamondSourcedTextInput" class="form-control bg-dark text-white border-secondary" rows="5"
                                placeholder="Enter text content..."></textarea>
                        </div>
                        <div class="mb-3" id="diamondSourcedFileContainer" style="display: none;">
                            <label class="form-label text-white mb-2">Upload File:</label>
                            <input type="file" id="diamondSourcedFileInput"
                                class="form-control bg-dark text-white border-secondary" accept="video/*,image/*">
                            <small class="text-muted d-block mt-1">Max 100MB. Supported: MP4, MOV, AVI, MKV, WebM (video)
                                or JPG, PNG, GIF, WebP (image)</small>
                        </div>
                        <button type="button" id="submitDiamondSourcedBtn" class="btn btn-success">
                            <i class="bx bx-upload me-1"></i> Submit Content
                        </button>

                        <!-- Previous Submissions -->
                        <div id="diamondSourcedSubmissionsHistory" class="mt-4" style="display: none;">
                            <h6 class="text-white mb-3">Submission History</h6>
                            <div id="diamondSourcedSubmissionsList"></div>
                        </div>
                    </div>

                    <!-- Ring Status Submission Section -->
                    <div id="ringStatusSubmissionSection" style="display: none;" class="mb-4">
                        <h5 class="text-white mb-3">Submit Ring Status Content</h5>
                        <div class="mb-3">
                            <label class="form-label text-white mb-2">Content Type:</label>
                            <select id="ringStatusContentType" class="form-select bg-dark text-white border-secondary">
                                <option value="text">Text</option>
                                <option value="video">Video</option>
                                <option value="image">Image</option>
                            </select>
                        </div>
                        <div class="mb-3" id="ringStatusTextContainer">
                            <label class="form-label text-white mb-2">Text Content:</label>
                            <textarea id="ringStatusTextInput" class="form-control bg-dark text-white border-secondary" rows="5"
                                placeholder="Enter text content..."></textarea>
                        </div>
                        <div class="mb-3" id="ringStatusFileContainer" style="display: none;">
                            <label class="form-label text-white mb-2">Upload File:</label>
                            <input type="file" id="ringStatusFileInput"
                                class="form-control bg-dark text-white border-secondary" accept="video/*,image/*">
                            <small class="text-muted d-block mt-1">Max 100MB. Supported: MP4, MOV, AVI, MKV, WebM (video)
                                or JPG, PNG, GIF, WebP (image)</small>
                        </div>
                        <button type="button" id="submitRingStatusBtn" class="btn btn-success">
                            <i class="bx bx-upload me-1"></i> Submit Content
                        </button>

                        <!-- Previous Submissions -->
                        <div id="ringStatusSubmissionsHistory" class="mt-4" style="display: none;">
                            <h6 class="text-white mb-3">Submission History</h6>
                            <div id="ringStatusSubmissionsList"></div>
                        </div>
                    </div>

                    <!-- Certification Submission Section -->
                    <div id="certificationSubmissionSection" style="display: none;" class="mb-4">
                        <h5 class="text-white mb-3">Submit Certification Content</h5>
                        <div class="mb-3">
                            <label class="form-label text-white mb-2">Content Type:</label>
                            <select id="certificationContentType" class="form-select bg-dark text-white border-secondary">
                                <option value="text">Text</option>
                                <option value="video">Video</option>
                                <option value="image">Image</option>
                            </select>
                        </div>
                        <div class="mb-3" id="certificationTextContainer">
                            <label class="form-label text-white mb-2">Text Content:</label>
                            <textarea id="certificationTextInput" class="form-control bg-dark text-white border-secondary" rows="5"
                                placeholder="Enter text content..."></textarea>
                        </div>
                        <div class="mb-3" id="certificationFileContainer" style="display: none;">
                            <label class="form-label text-white mb-2">Upload File:</label>
                            <input type="file" id="certificationFileInput"
                                class="form-control bg-dark text-white border-secondary" accept="video/*,image/*">
                            <small class="text-muted d-block mt-1">Max 100MB. Supported: MP4, MOV, AVI, MKV, WebM (video)
                                or JPG, PNG, GIF, WebP (image)</small>
                        </div>
                        <button type="button" id="submitCertificationBtn" class="btn btn-success">
                            <i class="bx bx-upload me-1"></i> Submit Content
                        </button>

                        <!-- Previous Submissions -->
                        <div id="certificationSubmissionsHistory" class="mt-4" style="display: none;">
                            <h6 class="text-white mb-3">Submission History</h6>
                            <div id="certificationSubmissionsList"></div>
                        </div>
                    </div>

                    <hr class="border-secondary">

                    <h5 class="text-white mb-3 mt-4">Status Timeline</h5>
                    <div class="table-responsive">
                        <table class="table track-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-white border-secondary" style="width: 60px;">Status</th>
                                    <th class="text-white border-secondary">Stage</th>
                                    <th class="text-white border-secondary">Date</th>
                                    <th class="text-white border-secondary text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody id="trackingTableBody">
                                <!-- Will be populated dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Fix SweetAlert z-index to appear above modal */
        .swal2-container {
            z-index: 99999 !important;
        }

        /* Tracking table styling - dark theme */
        .track-table {
            width: 100%;
            background-color: transparent;
        }

        .track-table thead th {
            border-bottom: 2px solid #6c757d;
            font-weight: 600;
            color: #fff;
            padding: 15px 10px;
            background-color: transparent;
        }

        .track-table tbody tr {
            border-bottom: 1px solid #6c757d;
        }

        .track-table tbody tr:last-child {
            border-bottom: none;
        }

        .track-table tbody tr td {
            font-size: 14px;
            padding: 20px 10px;
            vertical-align: middle;
            color: #fff;
            border-color: #6c757d;
        }

        /* Checkbox wrapper with connecting line */
        .status-checkbox-wrapper {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            min-height: 60px;
            padding-bottom: 0;
        }

        .status-checkbox-wrapper::after {
            content: "";
            position: absolute;
            left: 50%;
            top: 100%;
            transform: translateX(-50%);
            width: 2px;
            height: 40px;
            background-color: #6c757d;
            z-index: 0;
        }

        .track-table tbody tr:last-child td .status-checkbox-wrapper::after {
            display: none;
        }

        /* Checkbox styling - dark theme */
        .status-checkbox {
            width: 24px;
            height: 24px;
            cursor: not-allowed;
            position: relative;
            z-index: 1;
            border-radius: 4px;
            border: 2px solid #6c757d;
            margin: 0;
            flex-shrink: 0;
            background-color: #495057;
        }

        .status-checkbox:checked {
            background-color: #71dd37;
            border-color: #71dd37;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='white' viewBox='0 0 16 16'%3E%3Cpath d='M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z'/%3E%3C/svg%3E");
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
        }

        .status-checkbox:disabled {
            opacity: 1;
        }

        .status-checkbox:disabled:not(:checked) {
            background-color: #495057;
            border-color: #6c757d;
        }

        /* Status badge styling - dark theme compatible */
        .status-badge-completed {
            background-color: #198754;
            color: #fff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge-pending {
            background-color: #6c757d;
            color: #fff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge-progress {
            background-color: #0dcaf0;
            color: #000;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Dark theme form controls */
        #orderTrackingModal .form-select {
            background-color: #212529;
            color: #fff;
        }

        #orderTrackingModal .form-select:focus {
            background-color: #212529;
            color: #fff;
            border-color: #86b7fe;
        }

        #orderTrackingModal .form-select option {
            background-color: #212529;
            color: #fff;
        }

        /* Improve table alignment */
        .track-table tbody tr td:first-child {
            text-align: center;
            width: 60px;
        }
    </style>
@endsection

@section('script')
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Configure SweetAlert to appear above modals
        if (typeof Swal !== 'undefined') {
            const originalFire = Swal.fire;
            Swal.fire = function(...args) {
                const result = originalFire.apply(this, args);
                setTimeout(() => {
                    const swalContainer = document.querySelector('.swal2-container');
                    if (swalContainer) {
                        swalContainer.style.zIndex = '99999';
                    }
                }, 10);
                return result;
            };
        }
    </script>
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

            let currentOrderId = null;

            $(document).on('click', '.view-details', function() {
                const id = $(this).data('id');
                currentOrderId = id;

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
                        // Define field labels mapping
                        const fieldLabels = {
                            'address': 'Address',
                            'address2': 'Address 2',
                            'city': 'City',
                            'country': 'Country',
                            'state': 'State/Province',
                            'zip': 'Zip Code'
                        };
                        
                        // Define order for display
                        const displayOrder = ['address', 'address2', 'city', 'country', 'state', 'zip'];
                        
                        // Display in order
                        displayOrder.forEach(key => {
                            if (shipping[key]) {
                                const label = fieldLabels[key] || key.charAt(0).toUpperCase() + key.slice(1);
                                shippingHTML += `<li><strong>${label}:</strong> ${shipping[key]}</li>`;
                            }
                        });
                    }
                    if (!shippingHTML) shippingHTML = '<li>N/A</li>';
                    $('#orderShipping').html(shippingHTML);

                    // Billing Address (key + value)
                    let billingHTML = '';
                    if (billing) {
                        // Define field labels mapping
                        const fieldLabels = {
                            'address': 'Address',
                            'address2': 'Address 2',
                            'city': 'City',
                            'country': 'Country',
                            'state': 'State/Province',
                            'zip': 'Zip Code'
                        };
                        
                        // Define order for display
                        const displayOrder = ['address', 'address2', 'city', 'country', 'state', 'zip'];
                        
                        // Display in order
                        displayOrder.forEach(key => {
                            if (billing[key]) {
                                const label = fieldLabels[key] || key.charAt(0).toUpperCase() + key.slice(1);
                                billingHTML += `<li><strong>${label}:</strong> ${billing[key]}</li>`;
                            }
                        });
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

                    // Additional Details (plain text column)
                    let additionalDetailsHTML = '';
                    const additionalDetails = res.additional_details;
                    if (additionalDetails && additionalDetails.trim() !== '') {
                        // Preserve line breaks and format as paragraphs
                        const formattedDetails = additionalDetails.replace(/\n/g, '<br>');
                        additionalDetailsHTML =
                            `<p class="text-white" style="white-space: pre-wrap;">${formattedDetails}</p>`;
                    } else {
                        additionalDetailsHTML =
                            '<p class="text-white-50">No additional details provided</p>';
                    }
                    $('#orderAdditionalDetails').html(additionalDetailsHTML);

                    // Product
                    $('#productName').text(o.product?.name ?? 'N/A');
                    $('#productPrice').text('$' + o.amount);

                    // Display customized order info if available, otherwise fall back to product meta_data
                    const orderInfo = res.order_info || {};
                    let metaHTML = '';

                    if (orderInfo && Object.keys(orderInfo).length > 0) {
                        // Display customized order information
                        const fieldLabels = {
                            'goldType': 'Gold Type',
                            'centerStoneCarat': 'Center Stone Carat',
                            'totalCaratWeight': 'Total Carat Weight',
                            'quality': 'Quality',
                            'ringSize': 'Ring Size',
                            'metal': 'Metal',
                            'stone': 'Stone',
                            'setting': 'Setting',
                            'bandWidth': 'Band Width',
                            'bandThickness': 'Band Thickness',
                            'engraving': 'Engraving',
                            'commission': 'Commission',
                            'royalties': 'Royalties'
                        };

                        // Format values based on field type
                        const formatValue = (key, value) => {
                            if (value === null || value === undefined || value === '')
                                return 'N/A';
                            if (key === 'goldType' && typeof value === 'string') {
                                return value.charAt(0).toUpperCase() + value.slice(1);
                            }
                            if ((key === 'centerStoneCarat' || key === 'totalCaratWeight') &&
                                typeof value === 'number') {
                                return value + ' carat';
                            }
                            if (key === 'commission' || key === 'royalties') {
                                return '$' + parseFloat(value).toFixed(2);
                            }
                            return value;
                        };

                        for (let key in orderInfo) {
                            // Skip internal fields that shouldn't be displayed
                            if (key === 'commission' || key === 'royalties') {
                                continue; // These are already shown elsewhere
                            }
                            const label = fieldLabels[key] || key.charAt(0).toUpperCase() + key
                                .slice(1).replace(/([A-Z])/g, ' $1').trim();
                            const value = formatValue(key, orderInfo[key]);
                            if (value !== 'N/A') {
                                metaHTML += `<li><strong>${label}:</strong> ${value}</li>`;
                            }
                        }

                        if (!metaHTML) {
                            metaHTML = '<li>No customization details available</li>';
                        }
                    } else {
                        // Fall back to original product meta_data if no order_info
                        for (let key in p.meta_data) {
                            metaHTML +=
                                `<li><strong>${key}:</strong> ${p.meta_data[key] ?? 'N/A'}</li>`;
                        }
                        if (!metaHTML) {
                            metaHTML = '<li>No product details available</li>';
                        }
                    }
                    $('#productMetaData').html(metaHTML);

                    // Product Images - show original product images as reference
                    // (Customized images are shown in Attachments section above)
                    let imageHTML = '';
                    if (p.images && Object.keys(p.images).length > 0) {
                        for (let key in p.images) {
                            imageHTML +=
                                `<img src="${p.images[key]}" width="120" class="rounded me-2 mb-2" alt="Product Image">`;
                        }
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

            // Track Order button handler
            $(document).on('click', '.track-order', function() {
                const id = $(this).data('id');
                currentOrderId = id;

                // Load order data and populate tracking modal
                loadOrderTracking(id);
            });

            function loadOrderTracking(orderId) {
                $.get("/admin/orders/" + orderId, function(res) {
                    // Set order number
                    $('#trackingOrderNumber').text(res.order.order_number || res.order.id);

                    // Define status order (removed cad_approved as it's handled separately)
                    const statusOrder = [{
                            key: 'order_placed',
                            label: 'Order Status'
                        },
                        {
                            key: 'diamond_sourced',
                            label: 'Diamond Sourced'
                        },
                        {
                            key: 'ring_in_production',
                            label: 'Ring Status'
                        },
                        {
                            key: 'certification',
                            label: 'Certification'
                        },
                        {
                            key: 'shipping',
                            label: 'Shipping'
                        },
                        {
                            key: 'delivered',
                            label: 'Delivered'
                        }
                    ];

                    // Get order stages
                    const orderStages = res.status_history || [];
                    const completedStatuses = orderStages.map(s => s.status);

                    // Find current status
                    const currentStatus = orderStages.find(s => s.is_current);
                    const currentStatusName = currentStatus ? currentStatus.status : null;

                    // Build tracking table with checkboxes
                    let tableHtml = '';
                    statusOrder.forEach(function(statusInfo, index) {
                        const isCompleted = completedStatuses.includes(statusInfo.key);
                        const isCurrent = currentStatusName === statusInfo.key;

                        // Get order stage entry
                        const statusEntry = orderStages.find(s => s.status === statusInfo.key);

                        let completedDate = null;
                        if (statusEntry && statusEntry.ended_at) {
                            const date = new Date(statusEntry.ended_at);
                            const day = String(date.getDate()).padStart(2, '0');
                            const month = String(date.getMonth() + 1).padStart(2, '0');
                            const year = date.getFullYear().toString().slice(-2);
                            completedDate = `${day}/${month}/${year}`;
                        } else if (isCompleted && statusEntry && statusEntry.started_at) {
                            const date = new Date(statusEntry.started_at);
                            const day = String(date.getDate()).padStart(2, '0');
                            const month = String(date.getMonth() + 1).padStart(2, '0');
                            const year = date.getFullYear().toString().slice(-2);
                            completedDate = `${day}/${month}/${year}`;
                        }

                        const statusText = (isCompleted && completedDate) ?
                            `Completed on: ${completedDate}` :
                            (isCurrent ? 'In Progress...' : 'Pending...');

                        const isChecked = (isCompleted || isCurrent);

                        let badgeClass = 'status-badge-pending';
                        let badgeText = 'Pending';

                        if (isCompleted) {
                            badgeClass = 'status-badge-completed';
                            badgeText = 'Completed';
                        } else if (isCurrent) {
                            badgeClass = 'status-badge-progress';
                            badgeText = 'In Progress';
                        }

                        tableHtml += `
                            <tr>
                                <td style="width: 60px; text-align: center;">
                                    <div class="status-checkbox-wrapper">
                                        <input type="checkbox" class="form-check-input status-checkbox" 
                                            ${isChecked ? 'checked' : ''} 
                                            disabled 
                                            title="${isChecked ? (isCurrent ? 'In Progress' : 'Completed') : 'Pending'}"
                                            style="width: 24px; height: 24px;">
                                    </div>
                                </td>
                                <td class="text-white">
                                    ${(isCompleted || isCurrent) ? '<strong class="text-white">' + statusInfo.label + '</strong>' : '<span class="text-white-50">' + statusInfo.label + '</span>'}
                                </td>
                                <td class="text-white">
                                    <span class="${(isCompleted || isCurrent) ? 'text-white' : 'text-white-50'}">${statusText}</span>
                                </td>
                                <td class="text-end">
                                    <span class="${badgeClass}">${badgeText}</span>
                                </td>
                            </tr>
                        `;
                    });

                    $('#trackingTableBody').html(tableHtml);

                    // Reset status select
                    $('#statusSelect').val('');

                    // Show/hide CAD submission section if order is placed (can submit CAD files)
                    // Also show if CAD stage exists (even if approved, admin can upload new versions if rejected)
                    const isOrderPlaced = completedStatuses.includes('order_placed');
                    const hasCadStage = orderStages.some(s => s.stage === 'cad_approved');

                    if (isOrderPlaced || hasCadStage) {
                        $('#cadSubmissionSection').show();
                        loadCadSubmissions(currentOrderId);
                    } else {
                        $('#cadSubmissionSection').hide();
                    }

                    // Show/hide Diamond Sourced section
                    const hasDiamondStage = orderStages.some(s => s.stage === 'diamond_sourced');
                    if (hasDiamondStage || completedStatuses.includes('cad_approved')) {
                        $('#diamondSourcedSubmissionSection').show();
                        loadSubmissions(currentOrderId, 'diamond_sourced');
                    } else {
                        $('#diamondSourcedSubmissionSection').hide();
                    }

                    // Show/hide Ring Status section
                    const hasRingStage = orderStages.some(s => s.stage === 'ring_in_production');
                    if (hasRingStage || completedStatuses.includes('diamond_sourced')) {
                        $('#ringStatusSubmissionSection').show();
                        loadSubmissions(currentOrderId, 'ring_status');
                    } else {
                        $('#ringStatusSubmissionSection').hide();
                    }

                    // Show/hide Certification section
                    const hasCertStage = orderStages.some(s => s.stage === 'certification');
                    if (hasCertStage || completedStatuses.includes('ring_in_production')) {
                        $('#certificationSubmissionSection').show();
                        loadSubmissions(currentOrderId, 'certification');
                    } else {
                        $('#certificationSubmissionSection').hide();
                    }

                    // Show modal
                    $('#orderTrackingModal').modal('show');
                }).fail(function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load order tracking information. Please try again.'
                    });
                });
            }

            // Update status button handler (in tracking modal)
            $('#updateStatusBtn').on('click', function() {
                const status = $('#statusSelect').val();
                if (!status) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Status Selected',
                        text: 'Please select a status to update.'
                    });
                    return;
                }

                if (!currentOrderId) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No order selected.'
                    });
                    return;
                }

                const statusLabels = {
                    'order_placed': 'Order Placed',
                    'diamond_sourced': 'Diamond Sourced',
                    'ring_in_production': 'Ring In Production',
                    'certification': 'Certification',
                    'shipping': 'Shipping',
                    'delivered': 'Delivered'
                };
                const statusLabel = statusLabels[status] || status.replace('_', ' ');

                Swal.fire({
                    title: 'Update Order Status?',
                    text: `Are you sure you want to update the order status to: ${statusLabel}?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Update',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Disable button and show loading
                        const $btn = $('#updateStatusBtn');
                        const originalHtml = $btn.html();
                        $btn.html(
                            '<span class="spinner-border spinner-border-sm me-1"></span>Updating...'
                        ).prop('disabled', true);

                        $.ajax({
                            url: `/admin/orders/${currentOrderId}/status`,
                            method: 'POST',
                            data: {
                                status: status,
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(response) {
                                if (response.success) {
                                    // Reset button immediately after successful response
                                    $btn.html(originalHtml).prop('disabled', false);

                                    // Show success message and reload data after it closes
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Success!',
                                        text: 'Order status updated successfully!',
                                        timer: 2000,
                                        showConfirmButton: false
                                    });

                                    // Reload tracking data after a short delay to allow Swal to show
                                    setTimeout(() => {
                                        loadOrderTracking(currentOrderId);
                                    }, 2500);
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Failed',
                                        text: response.message ||
                                            'Failed to update status'
                                    });
                                    $btn.html(originalHtml).prop('disabled', false);
                                }
                            },
                            error: function(xhr) {
                                const response = xhr.responseJSON || {};
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: response.message ||
                                        'Failed to update status. Please try again.'
                                });
                                $btn.html(originalHtml).prop('disabled', false);
                            }
                        });
                    }
                });
            });

            // Load CAD submissions
            function loadCadSubmissions(orderId) {
                $.get(`/admin/orders/${orderId}/submissions/cad`, function(res) {
                    if (res.success && res.submissions && res.submissions.length > 0) {
                        $('#cadSubmissionsHistory').show();
                        let html = '';
                        res.submissions.forEach(function(submission) {
                            const statusBadge = submission.status === 'approved' ?
                                '<span class="badge bg-success">Approved</span>' :
                                submission.status === 'rejected' ?
                                '<span class="badge bg-danger">Rejected</span>' :
                                submission.status === 'under_review' ?
                                '<span class="badge bg-info">Under Review</span>' :
                                '<span class="badge bg-warning">Pending</span>';

                            const files = submission.files || [];
                            let filesHtml = '';
                            files.forEach(function(file) {
                                const isImage = /\.(jpg|jpeg|png|gif)$/i.test(file.name ||
                                    file.path);
                                const is3D = /\.(glb|stl)$/i.test(file.extension || file
                                    .name ||
                                    file.path);
                                const fileUrl = file.url || file.path;

                                if (isImage) {
                                    filesHtml +=
                                        `<img src="${fileUrl}" class="rounded me-2 mb-2" style="max-width: 100px; max-height: 100px;" alt="CAD File">`;
                                } else if (is3D) {
                                    filesHtml +=
                                        `<div class="mb-2"><a href="${fileUrl}" target="_blank" class="btn btn-sm btn-outline-light me-2">${file.name || 'View 3D Model'} (.${file.extension || 'glb'})</a></div>`;
                                } else {
                                    filesHtml +=
                                        `<a href="${fileUrl}" target="_blank" class="btn btn-sm btn-outline-light me-2 mb-2">${file.name || 'Download'}</a>`;
                                }
                            });

                            html += `
                                <div class="card bg-dark border-secondary mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="text-white mb-0">Version ${submission.version}</h6>
                                            ${statusBadge}
                                        </div>
                                        <p class="text-muted small mb-2">Submitted: ${new Date(submission.submitted_at).toLocaleString()}</p>
                                        ${submission.notes ? `<p class="text-white small mb-2"><strong>Notes:</strong> ${submission.notes}</p>` : ''}
                                        ${submission.feedback ? `<p class="text-danger small mb-2"><strong>Feedback:</strong> ${submission.feedback}</p>` : ''}
                                        <div class="mt-2">${filesHtml}</div>
                                    </div>
                                </div>
                            `;
                        });
                        $('#cadSubmissionsList').html(html);
                    } else {
                        $('#cadSubmissionsHistory').hide();
                    }
                }).fail(function() {
                    $('#cadSubmissionsHistory').hide();
                });
            }

            // Submit CAD files
            $('#submitCadBtn').on('click', function() {
                const files = $('#cadFilesInput')[0].files;
                if (!files || files.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Files Selected',
                        text: 'Please select at least one file to upload.'
                    });
                    return;
                }

                const formData = new FormData();
                for (let i = 0; i < files.length; i++) {
                    formData.append('files[]', files[i]);
                }
                formData.append('notes', $('#cadNotesInput').val());
                formData.append('_token', '{{ csrf_token() }}');

                const $btn = $('#submitCadBtn');
                const originalHtml = $btn.html();
                $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Uploading...').prop(
                    'disabled', true);

                $.ajax({
                    url: `/admin/orders/${currentOrderId}/submissions/cad`,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: 'CAD files submitted successfully!',
                                timer: 2000,
                                showConfirmButton: false
                            });
                            $('#cadFilesInput').val('');
                            $('#cadNotesInput').val('');
                            loadCadSubmissions(currentOrderId);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Failed',
                                text: response.message || 'Failed to submit CAD files'
                            });
                        }
                        $btn.html(originalHtml).prop('disabled', false);
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON || {};
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message ||
                                'Failed to submit CAD files. Please try again.'
                        });
                        $btn.html(originalHtml).prop('disabled', false);
                    }
                });
            });

            // Content type toggle handlers
            function setupContentTypeToggle(prefix) {
                $(`#${prefix}ContentType`).on('change', function() {
                    const contentType = $(this).val();
                    if (contentType === 'text') {
                        $(`#${prefix}TextContainer`).show();
                        $(`#${prefix}FileContainer`).hide();
                        $(`#${prefix}FileInput`).val('');
                    } else {
                        $(`#${prefix}TextContainer`).hide();
                        $(`#${prefix}FileContainer`).show();
                        $(`#${prefix}TextInput`).val('');
                    }
                });
                // Trigger initial state
                $(`#${prefix}ContentType`).trigger('change');
            }

            // Setup content type toggles
            setupContentTypeToggle('diamondSourced');
            setupContentTypeToggle('ringStatus');
            setupContentTypeToggle('certification');

            // Load submissions for a specific type (for admin history)
            function loadSubmissions(orderId, type) {
                $.get(`/admin/orders/${orderId}/submissions/${type}`, function(res) {
                    const prefix = type === 'diamond_sourced' ? 'diamondSourced' :
                        type === 'ring_status' ? 'ringStatus' : 'certification';

                    if (res.success && res.submissions && res.submissions.length > 0) {
                        $(`#${prefix}SubmissionsHistory`).show();
                        let html = '';
                        res.submissions.forEach(function(submission) {
                            const statusBadge = submission.status === 'approved' ?
                                '<span class="badge bg-success">Approved</span>' :
                                submission.status === 'rejected' ?
                                '<span class="badge bg-danger">Rejected</span>' :
                                submission.status === 'under_review' ?
                                '<span class="badge bg-info">Under Review</span>' :
                                '<span class="badge bg-warning">Pending</span>';

                            let contentHtml = '';

                            // Check if it's text content
                            if (submission.notes) {
                                contentHtml =
                                    `<p class="text-white mb-2"><strong>Text Content:</strong><br>${submission.notes}</p>`;
                            }

                            // Check if it's file content
                            if (submission.files && Array.isArray(submission.files) && submission
                                .files.length > 0) {
                                const file = submission.files[0];
                                const fileUrl = file.url || file.path;
                                const extension = (file.extension || '').toLowerCase();
                                const isVideo = ['mp4', 'mov', 'avi', 'mkv', 'webm'].includes(
                                    extension);
                                const isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(
                                    extension);

                                if (isVideo) {
                                    contentHtml +=
                                        `<div class="mb-2"><video controls style="max-width: 100%; max-height: 300px;"><source src="${fileUrl}" type="video/${extension || 'mp4'}"></video></div>`;
                                } else if (isImage) {
                                    contentHtml +=
                                        `<div class="mb-2"><img src="${fileUrl}" alt="${file.name || 'Image'}" style="max-width: 100%; max-height: 300px; object-fit: contain;"></div>`;
                                } else {
                                    contentHtml +=
                                        `<div class="mb-2"><a href="${fileUrl}" target="_blank" class="btn btn-sm btn-outline-light">${file.name || 'Download File'}</a></div>`;
                                }
                                contentHtml +=
                                    `<p class="text-muted small"><a href="${fileUrl}" target="_blank">${file.name || 'Download File'}</a></p>`;
                            }

                            html += `
                                <div class="card bg-dark border-secondary mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="text-white mb-0">Version ${submission.version}</h6>
                                            ${statusBadge}
                                        </div>
                                        <p class="text-muted small mb-2">Submitted: ${new Date(submission.submitted_at).toLocaleString()}</p>
                                        ${contentHtml}
                                    </div>
                                </div>
                            `;
                        });
                        $(`#${prefix}SubmissionsList`).html(html);
                    } else {
                        $(`#${prefix}SubmissionsHistory`).hide();
                    }
                }).fail(function() {
                    $(`#${prefix}SubmissionsHistory`).hide();
                });
            }

            // Submit content handler
            function setupSubmitHandler(prefix, type, routeName) {
                $(`#submit${prefix.charAt(0).toUpperCase() + prefix.slice(1)}Btn`).on('click', function() {
                    const contentType = $(`#${prefix}ContentType`).val();
                    const formData = new FormData();
                    formData.append('_token', '{{ csrf_token() }}');

                    if (contentType === 'text') {
                        const textContent = $(`#${prefix}TextInput`).val();
                        if (!textContent || textContent.trim() === '') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'No Content',
                                text: 'Please enter text content.'
                            });
                            return;
                        }
                        formData.append('content', textContent);
                    } else {
                        const fileInput = $(`#${prefix}FileInput`)[0];
                        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'No File Selected',
                                text: 'Please select a file to upload.'
                            });
                            return;
                        }
                        const file = fileInput.files[0];
                        formData.append('file', file);
                    }

                    const btnId = `submit${prefix.charAt(0).toUpperCase() + prefix.slice(1)}Btn`;
                    const $btn = $(`#${btnId}`);
                    const originalHtml = $btn.html();
                    $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Submitting...')
                        .prop('disabled', true);

                    $.ajax({
                        url: `/admin/orders/${currentOrderId}/submissions/${routeName}`,
                        method: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message ||
                                        'Content submitted successfully!',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                                // Clear inputs
                                $(`#${prefix}TextInput`).val('');
                                $(`#${prefix}FileInput`).val('');
                                // Reload submissions
                                loadSubmissions(currentOrderId, type);
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Failed',
                                    text: response.message || 'Failed to submit content'
                                });
                            }
                            $btn.html(originalHtml).prop('disabled', false);
                        },
                        error: function(xhr) {
                            const response = xhr.responseJSON || {};
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message ||
                                    'Failed to submit content. Please try again.'
                            });
                            $btn.html(originalHtml).prop('disabled', false);
                        }
                    });
                });
            }

            // Setup submit handlers
            setupSubmitHandler('diamondSourced', 'diamond_sourced', 'diamond-sourced');
            setupSubmitHandler('ringStatus', 'ring_status', 'ring-status');
            setupSubmitHandler('certification', 'certification', 'certification');
        });
    </script>
@endsection
