@extends('layouts.app')

@section('content')
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .order-header {
            text-align: center;
            margin-bottom: 20px;
            padding: 40px 20px 10px;
            border-radius: 10px;
            border: 0px solid #8B4513;
        }

        .order-header h1 {
            color: #000;
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .order-subtitle {
            color: #000;
            font-size: 1.1rem;
        }

        .order-list {
            background: transparent;
            overflow: hidden;
        }

        .order-item {
            padding: 25px;
            border-bottom: 1px solid #000;
            transition: background-color 0.3s ease;
        }

        .order-item:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .product-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #bbbbbb;
            flex-shrink: 0;
        }

        .order-details {
            flex: 1;
            min-width: 0;
        }

        .order-number {
            color: #000;
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 5px;
        }

        .product-name {
            color: #000;
            font-weight: 500;
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .order-date {
            color: #000;
            font-size: 0.9rem;
            margin-bottom: 3px;
        }

        .designer-name {
            color: #000;
            font-size: 0.9rem;
            font-style: normal;
        }

        .order-pricing {
            text-align: center;
            margin-left: auto;
            flex: 0 0 23%;
            padding-right: 4%;
        }

        .order-amount {
           color: #322;
            font-weight: 600;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .status-badge {
            padding: 3px 12px;
            border-radius: 0px;
            font-weight: 500;
            font-size: 1rem;
            text-transform: capitalize;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            display: inline-block;
        }

        .status-paid {
            /*background: #d4edda;*/
            color: #155724;
            /*border: 1px solid #c3e6cb;*/
        }

        .status-pending {
            /*background: #fff3cd;*/
            color: #856404;
            /*border: 1px solid #ffeaa7;*/
        }

        .status-cancelled {
            /*background: #f8d7da;*/
            color: #721c24;
            /*border: 1px solid #f5c6cb;*/
        }

        .order-actions {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
            margin-right: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .buy-btn {
            display: inline-block;
            text-align: center;
            width: auto;
            float: right;
            margin-top: 7px;
            font-size: 15px;
            padding: 8px 28px;
            text-decoration: none;
            color: #d1ffff;
            border: 1px solid #537d7f;
        }

        .btn-secondary {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            border-radius: 30px 30px;
            padding: 13px 31px;
            margin-top: 4px;
            font-weight: 600;
            border: 1px solid #406a6c;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            margin-right: 0;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .btn-secondary:hover {
            background: linear-gradient(90deg, rgb(20 45 49) 16%, rgb(75 115 117) 80%);
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            color: white;
            transform: translateY(-1px);
        }

        .no-orders {
            text-align: center;
            padding: 60px 40px;
            background: transparent;
            border-radius: 10px;
            border: 1px solid #8B4513;
        }

        .no-orders h3 {
            color: #000;
            font-size: 1.8rem;
            margin-bottom: 15px;
        }

        .no-orders p {
            color: #000;
            font-size: 1.1rem;
            margin-bottom: 25px;
        }

        .btn-browse {
            background: #6c757d;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }

        .btn-browse:hover {
            background: #5a6268;
            color: white;
        }

        .modal-content {
            background-color: #92918ed9;
            padding: 20px;
            border-radius: 29px;
            text-align: center;
            width: 100%;
            color: #fff;
            backdrop-filter: blur(6px);
            box-shadow: -1px 1px 1px 4px #585653;
            border: 0px;
        }

        .modal-header {
            border: 0px;
            padding: 0px 15px;
        }

        .order-cont strong {
            display: inline-block;
            width: 112px;
            font-weight: 500;
        }

        .order-cont strong,
        .order-cont span {
            color: #f5e6d7;
            font-size: 14px;
            padding-bottom: 4px;
        }

        #modalSpecifications div {
            color: #f5e6d7;
            font-size: 14px;
            padding-bottom: 4px;
        }

        .btn-close {
            right: 17px;
            top: 17px;
            font-size: 13px;
            outline: none;
            box-shadow: 0px 0px;
        }
        .track-table {
                width: 100%;
                max-width: 915px;
                margin: 0px auto;
            }
        .track-table tbody tr td {
            background-color: transparent;
            font-size: 15px;
            font-weight: 400;
            border: 0px;
            padding: 12px 10px;
            letter-spacing: 0.3px;
            color: #413e3e;
        }
        .track-table tbody tr td button {
                background: transparent;
                border: 0px;
                text-decoration: 2px underline;
            }
        .fill-check {
            background-color: #323131;
            color: #fff;
            border-radius: 5px 5px;
            display: inline-block;
            padding: 3px 4px;
            font-size: 20px;
            line-height: 1;
            position: relative;
        }
        .no-fill{
            background-color: #BBBBBB;
            border-radius: 5px 5px;
            display: inline-block;
            padding: 3px 4px;
            font-size: 20px;
            line-height: 1;
            width: 30px;
           height: 29px;
        }
        .fill-check:before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            width: 1px;
            height: 100%;
            background-color: #222;
            bottom: -26px;
            margin: auto;
        }
        .track-table tbody tr:last-child td:last-child .fill-check:before {  background: transparent; }

    </style>

    <div class="container">
        <!-- Header -->
        <div class="order-header">
            <h1>Your Orders</h1>
            <!-- <p class="order-subtitle">Track and manage all your orders in one place</p> -->
        </div>

 
            <div class="order-list">
 
                    <div class="order-item">
                        <div class="order-content">
                            <!-- Product Image -->
                                <img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/generated/generated_68e02ccf8b224.png" alt="" class="product-image">
                              
                          <!-- Order Details -->
                            <div class="order-details" data-bs-toggle="collapse" data-bs-target="#product-show1">
                                 <div class="order-number"> Product 1 </div>  

                                <div class="order-date"> Ordered on :  12/11/25  </div>
                                <div class="designer-name">Order id: xx9092809320xx </div>
                               
                            </div>

                            <!-- Pricing and Actions -->
                            <div class="order-pricing">
                                <div class="order-amount">$2250</div>

                                <div class="mb-2">
                                    <span class="status-badge status-failed text-danger">
                                        Payment Failed!
                                    </span>
                                </div>

                                <!-- <div class="order-actions">
                                    <button class="btn-secondary view-order-details border-0 mt-0" data-order-id="12"
                                        data-order=''>
                                        View Details
                                    </button>
                                </div> -->
                            </div>
                        </div>
                    </div>

                        <div id="product-show1" class="collapse pb-3 border-bottom mb-4 border-dark">
                            <table class="table track-table bg-transparent">
                                <tr>
                                    <td><strong> Order Status </strong> </td>
                                    <td> Completed on :  12/10/2025 </td>
                                    <td>  <button class="" data-order-id="12"
                                        data-order=''> View Details</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td><strong> CAD Approved</strong> </td>
                                    <td> Completed on :  14/10/2025 </td>
                                    <td><button class="" data-order-id="13" data-order=''> View CAD </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Diamond Sourced </td>
                                    <td> Pending... </td>
                                    <td><button class="" data-order-id="14" data-order=''>  View Diamond </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> <strong> Ring Status </strong> </td>
                                    <td> Completed on :  16/10/2025 </td>
                                    <td><button class="" data-order-id="16" data-order=''>  View Info</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Certification </td>
                                    <td> Pending</td>
                                    <td><button class="" data-order-id="17" data-order=''>  View Cart </button> </td>
                                    <td> <span class="no-fill"> </span> </td>
                                </tr>
                                <tr>
                                    <td> Shipping </td>
                                    <td> Pending</td>
                                    <td><button class="" data-order-id="18" data-order=''>  View Address </button> </td>
                                    <td> <span class="no-fill"></span> </td>
                                </tr>
                                <tr>
                                    <td> Delivered </td>
                                    <td> Pending</td>
                                    <td><button class="" data-order-id="18" data-order=''>  View Address </button> </td>
                                    <td> <span class="no-fill"></span> </td>
                                </tr>

                            </table>   
                        </div>
                


                       <div class="order-item">
                        <div class="order-content">
                            <!-- Product Image -->
                                <img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/generated/generated_68e02ccf8b224.png" alt="" class="product-image">
                              
                          <!-- Order Details -->
                            <div class="order-details" data-bs-toggle="collapse" data-bs-target="#product-show2">
                                 <div class="order-number"> Product 2 </div>  

                                <div class="order-date"> Ordered on :  13/11/25  </div>
                                <div class="designer-name">Order id: xx9092809320xx </div>
                               
                            </div>

                            <!-- Pricing and Actions -->
                            <div class="order-pricing">
                                <div class="order-amount">$1250</div>

                                <div class="mb-2">
                                    <span class="status-badge status-failed text-success">
                                       Process
                                    </span>
                                </div>

                                <div class="order-actions">
                                    <button class="btn-secondary view-order-details border-0 mt-0" data-order-id="12"
                                        data-order=''>
                                        View Details
                                    </button>

   
                                </div>
                            </div>
                        </div>
                    </div>

                        <div id="product-show2" class="collapse pb-3 border-bottom mb-4 border-dark">
                            <table class="table track-table bg-transparent">
                                <tr>
                                    <td><strong> Order Status </strong> </td>
                                    <td> Completed on :  12/10/2025 </td>
                                    <td>  <button class="" data-order-id="12"
                                        data-order=''> View Details</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td><strong> CAD Approved</strong> </td>
                                    <td> Completed on :  14/10/2025 </td>
                                    <td><button class="" data-order-id="13" data-order=''> View CAD </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Diamond Sourced </td>
                                    <td> Pending... </td>
                                    <td><button class="" data-order-id="14" data-order=''>  View Diamond </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> <strong> Ring Status </strong> </td>
                                    <td> Completed on :  16/10/2025 </td>
                                    <td><button class="" data-order-id="16" data-order=''>  View Info</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Certification </td>
                                    <td> Pending</td>
                                    <td><button class="" data-order-id="17" data-order=''>  View Cart </button> </td>
                                    <td> <span class="no-fill"> </span> </td>
                                </tr>
                                <tr>
                                    <td> Shipping </td>
                                    <td> Pending</td>
                                    <td><button class="" data-order-id="18" data-order=''>  View Address </button> </td>
                                    <td> <span class="no-fill"></span> </td>
                                </tr>
                                <tr>
                                    <td> Delivered </td>
                                    <td> Pending</td>
                                    <td><button class="" data-order-id="18" data-order=''>  View Address </button> </td>
                                    <td> <span class="no-fill"></span> </td>
                                </tr>

                            </table>   
                        </div>

            </div>
        

        <!-- Order Details Modal -->
        <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title">Order Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-4 details-generate">
                                <h4 class="mb-3 text-white text-start">Order Information</h4>
                                <table class="table mb-3">
                                    <tbody>
                                        <tr>
                                            <td>Order Number</td>
                                            <td id="modalOrderNumber"></td>
                                        </tr>
                                        <tr>
                                            <td>Status</td>
                                            <td id="modalOrderStatus"></td>
                                        </tr>
                                        <tr>
                                            <td>Date</td>
                                            <td id="modalOrderDate"></td>
                                        </tr>
                                        <tr>
                                            <td>Total Amount</td>
                                            <td id="modalOrderTotal"></td>
                                        </tr>
                                    </tbody>
                                </table>

                                <h4 class="mb-2 mt-4 fw-bold text-white text-start">Product Details</h4>
                                <div class="mb-3 text-start order-cont">

                                    <div class="text-white"><strong>Product:</strong> <span id="modalProductName"></span>
                                    </div>
                                    <div class="text-white"><strong>Designer:</strong> <span
                                            id="modalProductDesigner"></span></div>
                                    <div class="text-white"><strong>Price:</strong> <span id="modalProductPrice"></span>
                                    </div>
                                </div>

                                <!-- Custom Specifications -->
                                <h4 class="mb-2 text-white text-start fw-bold mt-4">Custom Specifications</h4>
                                <div id="modalSpecifications" class="text-white text-start order-cont">
                                    <!-- Will be populated by JavaScript -->
                                </div>


                            </div>


                            <div class="col-md-4">
                                <!-- Product Details -->

                                <div class="pt-5">
                                    <img id="modalProductImage" src="" alt="Product" class="img-fluid img-generate"
                                        style="max-width: 100%">
                                </div>


                                <!-- Payment Action -->
                                <div class="mt-3" id="paymentActionSection" style="display: none;">
                                    <button id="completePaymentBtn" class="btn btn-success btn-lg w-100">Complete
                                        Payment</button>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="col-md-4 details-generate">
                                <!-- Customer Information -->
                                <h5 class="mb-3 text-white text-start">Customer Information</h5>
                                <table class="table mb-4 details-generate">
                                    <tbody>
                                        <tr>
                                            <td>Name</td>
                                            <td id="modalCustomerName"></td>
                                        </tr>
                                        <tr>
                                            <td>Email</td>
                                            <td id="modalCustomerEmail"></td>
                                        </tr>
                                        <tr>
                                            <td>Additional Details</td>
                                            <td id="modalCustomerAdditional"></td>
                                        </tr>
                                    </tbody>
                                </table>

                                <!-- Shipping Address -->
                                <h5 class="mb-3 text-white text-start">Shipping Address</h5>
                                <table class="table mb-4">
                                    <tbody id="modalShippingInfo">
                                        <!-- Will be populated by JavaScript -->
                                    </tbody>
                                </table>

                                <!-- Billing Address -->
                                <h5 class="mb-3 text-white text-start">Billing Address</h5>
                                <table class="table">
                                    <tbody id="modalBillingInfo">
                                        <!-- Will be populated by JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // View Order Details
                document.querySelectorAll('.view-order-details').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');

                        // Fetch detailed order data
                        fetch(`/orders/${orderId}`)
                            .then(response => response.json())
                            .then(data => {
                                populateOrderModal(data);
                                var modal = new bootstrap.Modal(document.getElementById(
                                    'orderDetailsModal'));
                                modal.show();
                            })
                            .catch(error => {
                                console.error('Error fetching order details:', error);
                                alert('Error loading order details');
                            });
                    });
                });

                // Complete Payment Button
                document.querySelectorAll('.complete-payment').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        if (confirm(
                                'This will redirect you to Stripe to complete your payment. Continue?'
                            )) {
                            window.location.href = `/checkout/renew/${orderId}`;
                        }
                    });
                });

                function populateOrderModal(data) {
                    // Order Information
                    document.getElementById('modalOrderNumber').textContent = data.order.order_number || data.order.id;
                    const status = data.order.payment_status.toLowerCase();
                    document.getElementById('modalOrderStatus').textContent = status.charAt(0).toUpperCase() + status
                        .slice(1);
                    document.getElementById('modalOrderDate').textContent = new Date(data.order.created_at)
                        .toLocaleDateString();
                    document.getElementById('modalOrderTotal').textContent =
                        `$${parseFloat(data.totalAmount).toFixed(2)}`;

                    // Show payment action if not paid
                    const paymentSection = document.getElementById('paymentActionSection');
                    if (status !== 'paid') {
                        paymentSection.style.display = 'block';
                        document.getElementById('completePaymentBtn').setAttribute('data-order-id', data.order.id);

                        // Add click handler for modal Complete Payment button
                        document.getElementById('completePaymentBtn').onclick = function() {
                            if (confirm('This will redirect you to Stripe to complete your payment. Continue?')) {
                                window.location.href = `/checkout/renew/${data.order.id}`;
                            }
                        };
                    } else {
                        paymentSection.style.display = 'none';
                    }

                    // Product Information
                    if (data.order.product) {
                        document.getElementById('modalProductName').textContent = data.order.product.name || 'N/A';
                        document.getElementById('modalProductImage').src = data.productImage ||
                            '/assets/images/no-image.jpeg';

                        if (data.order.product.user) {
                            document.getElementById('modalProductDesigner').textContent = data.order.product.user.name;
                        }
                    }
                    document.getElementById('modalProductPrice').textContent =
                        `$${parseFloat(data.totalAmount).toFixed(2)}`;

                    // Customer Information
                    document.getElementById('modalCustomerName').textContent = data.customerName || 'Not provided';
                    document.getElementById('modalCustomerEmail').textContent = data.customerInfo.email ||
                        'Not provided';
                    document.getElementById('modalCustomerAdditional').textContent = data.customerInfo
                        .additional_details || 'N/A';

                    // Custom Specifications
                    const specsDiv = document.getElementById('modalSpecifications');
                    specsDiv.innerHTML = '';
                    if (data.orderInfo && Object.keys(data.orderInfo).length > 0) {
                        const specFields = {
                            'goldType': {
                                label: 'Gold Type',
                                format: val => val.charAt(0).toUpperCase() + val.slice(1)
                            },
                            'goldKarat': {
                                label: 'Gold Karat',
                                format: val => val
                            },
                            'ringSize': {
                                label: 'Ring Size',
                                format: val => `${val} (US)`
                            },
                            'quality': {
                                label: 'Quality',
                                format: val => val.charAt(0).toUpperCase() + val.slice(1)
                            },
                            'diamondShape': {
                                label: 'Diamond Shape',
                                format: val => val
                            },
                            'centerStoneCarat': {
                                label: 'Center Stone Carat',
                                format: val => `${val} carat`
                            },
                            'totalCaratWeight': {
                                label: 'Total Carat Weight',
                                format: val => `${val} carat`
                            },
                        };
                        Object.keys(specFields).forEach(key => {
                            if (data.orderInfo[key]) {
                                const field = specFields[key];
                                specsDiv.innerHTML +=
                                    `<div><strong>${field.label}:</strong> ${field.format(data.orderInfo[key])}</div>`;
                            }
                        });
                    } else {
                        specsDiv.innerHTML = '<div>No custom specifications provided.</div>';
                    }

                    // Shipping Information
                    const shippingTbody = document.getElementById('modalShippingInfo');
                    shippingTbody.innerHTML = '';
                    if (data.shippingAddress && Object.keys(data.shippingAddress).length > 0) {
                        const addressFields = {
                            'address': 'Address',
                            'address2': 'Address 2',
                            'city': 'City',
                            'state': 'State',
                            'zip': 'ZIP',
                            'country': 'Country'
                        };
                        Object.keys(addressFields).forEach(key => {
                            if (data.shippingAddress[key]) {
                                shippingTbody.innerHTML +=
                                    `<tr><td>${addressFields[key]}</td><td>${data.shippingAddress[key]}</td></tr>`;
                            }
                        });
                    } else {
                        shippingTbody.innerHTML = '<tr><td colspan="2">No shipping address provided</td></tr>';
                    }

                    // Billing Information
                    const billingTbody = document.getElementById('modalBillingInfo');
                    billingTbody.innerHTML = '';
                    if (data.billingAddress && Object.keys(data.billingAddress).length > 0) {
                        const addressFields = {
                            'address': 'Address',
                            'address2': 'Address 2',
                            'city': 'City',
                            'state': 'State',
                            'zip': 'ZIP',
                            'country': 'Country'
                        };
                        Object.keys(addressFields).forEach(key => {
                            if (data.billingAddress[key]) {
                                billingTbody.innerHTML +=
                                    `<tr><td>${addressFields[key]}</td><td>${data.billingAddress[key]}</td></tr>`;
                            }
                        });
                    } else {
                        billingTbody.innerHTML = '<tr><td colspan="2">No billing address provided</td></tr>';
                    }
                }
            });
        </script>
    </div>
@endsection
