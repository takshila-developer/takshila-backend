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
        .modal-body .details-generate h5 {
            font-weight: 600;
            letter-spacing: 1px;
            font-size: 18px;
        }
        .modal-body .details-generate h6 {
            margin-bottom: 10px !important;
            font-size: 17px;
        }
        .modal-body .details-generate p {
            font-weight: 300;
            font-size: 15px;
            max-width: 269px;
            line-height: 1.4;
        }
        .modal-body .carousel .carousel-inner {
            width: 75%;
            margin: auto;
            border-radius: 15px 15px;
        }
        .modal-body .carousel .carousel-control-prev svg, .modal-body .carousel .carousel-control-next svg {
                background-color: #fff;
                border-radius: 16px;
                padding: 8px;
                width: 46px;
                height: 46px;
            }
        .modal-body .carousel .carousel-indicators {
                    position: absolute;
                    bottom: -47px;
        }
        .modal-body .carousel .carousel-indicators button {
            width: 9px;
            height: 9px;
            border-radius: 50% 50%;
            margin: 0px 4px;
        }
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
                                    <td>  <button class="" data-bs-toggle="modal" data-bs-target="#orderDetailsModal"> View Details</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td><strong> CAD Approved</strong> </td>
                                    <td> Completed on :  14/10/2025 </td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#cadDetailsModal"> View CAD </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Diamond Sourced </td>
                                    <td> Pending... </td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#diamondDetailsModal">  View Diamond </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> <strong> Ring Status </strong> </td>
                                    <td> Completed on :  16/10/2025 </td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#ringstatusModal">  View Info</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Certification </td>
                                    <td> Pending</td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#certificationModal">  View Cart </button> </td>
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
                                    <td> Completed on :  13/10/2025 </td>
                                    <td>  <button class="" data-bs-toggle="modal" data-bs-target="#orderDetailsModal"> View Details</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td><strong> CAD Approved</strong> </td>
                                    <td> Completed on :  16/10/2025 </td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#cadDetailsModal"> View CAD </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Diamond Sourced </td>
                                    <td> Pending... </td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#diamondDetailsModal">  View Diamond </button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> <strong> Ring Status </strong> </td>
                                    <td> Completed on :  19/10/2025 </td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#ringstatusModal">  View Info</button> </td>
                                    <td> <span class="fill-check"><svg xmlns="http://www.w3.org/2000/svg" height="21px" viewBox="0 -960 960 960" width="21px" fill="#fff"><path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z"/></svg></span> </td>
                                </tr>
                                <tr>
                                    <td> Certification </td>
                                    <td> Pending</td>
                                    <td><button class="" data-bs-toggle="modal" data-bs-target="#certificationModal">  View Cart </button> </td>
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
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Order Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-12 details-generate text-start">
                                <div class="row">
                                     <div class="col-sm-6">
                                        <h5 class="mb-3 text-white text-uppercase"> Payment Received </h5>
                                    </div>
                                        <div class="col-sm-6 text-end"><h5 class="text-white mb-0">Order Amount:  $xxxx.00  </h5></div>
                                </div>
                                <h6 class="mb-3 text-white text-start"> Order Secured </h6>
                                 <p class="text-white"> Payment verified and your build slot is reserved. </p>

                                 
                                  <div class="row mt-5">
                                     <div class="col-sm-6">
                                        <h5 class="mb-3 text-white text-uppercase"> ORDER CONFIRMED </h5>
                                    </div>
                                        <div class="col-sm-6 text-end"><h5 class="text-white mb-0">Order id:  XX9283929XX  </h5></div>
                                </div>
                                     <h6 class="mb-3 text-white text-start"> Artisan Assigned </h6>
                                     <p class="text-white"> Your order is now with our master atelier. </p>


                            </div>

   
 
                        </div>
                    </div>
                </div>
            </div>
        </div>



         <!-- CAD Details Modal -->
        <div class="modal fade" id="cadDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Cad Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            
                            <div id="cadslide" class="carousel slide" data-bs-ride="carousel">

                              <!-- Indicators/dots -->
                              <div class="carousel-indicators">
                                <button type="button" data-bs-target="#cadslide" data-bs-slide-to="0" class="active"></button>
                                <button type="button" data-bs-target="#cadslide" data-bs-slide-to="1"></button>
                                <button type="button" data-bs-target="#cadslide" data-bs-slide-to="2"></button>
                              </div>

                              <!-- The slideshow/carousel -->
                              <div class="carousel-inner">
                                <div class="carousel-item active">
                                  <img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/generated/generated_6900da89bc3cc.png" alt="Los Angeles" class="d-block w-100">
                                </div>
                                <div class="carousel-item">
                                  <img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/generated/generated_6900da5b0b569.png" alt="Chicago" class="d-block w-100">
                                </div>
                                <div class="carousel-item">
                                  <img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/generated/generated_6900da1d3cafb.png" alt="New York" class="d-block w-100">
                                </div>
                              </div>

                              <!-- Left and right controls/icons -->
                              <button class="carousel-control-prev" type="button" data-bs-target="#cadslide" data-bs-slide="prev">
                                    <svg xmlns="http://www.w3.org/2000/svg" height="32px" viewBox="0 -960 960 960" width="32px" fill="#000"><path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"/></svg>
                              </button>
                              <button class="carousel-control-next" type="button" data-bs-target="#cadslide" data-bs-slide="next">
                                 <svg xmlns="http://www.w3.org/2000/svg" height="32px" viewBox="0 -960 960 960" width="32px" fill="#000"><path d="m560-240-56-58 142-142H160v-80h486L504-662l56-58 240 240-240 240Z"/></svg>
                              </button>
                            </div>
 
                        </div>
                    </div>
                </div>
            </div>
        </div>




        <!-- Diamond Details Modal -->
        <div class="modal fade" id="diamondDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100"> Diamond Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-12 details-generate text-start">
                                
                                <h6 class="mb-3 text-white text-start"> Diamond Size </h6>
                                 <p class="text-white"> Lorem ipsum dolor sit amet, consectetur adipiscing elit. Mauris non rhoncus dolor. Aliquam arcu ante, dictum ac est sit amet, tempor dictum lorem.  </p>

                                  
                                     <h6 class="mb-3 text-white text-start"> Diamond Process </h6>
                                     <p class="text-white"> Your order is now with our master atelier. </p>


                            </div>

   
 
                        </div>
                    </div>
                </div>
            </div>
        </div>



        <!-- Ring status Modal -->
        <div class="modal fade" id="ringstatusModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100"> Ring Status </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-6 details-generate text-start">
                                <div class="row">
                                        <h5 class="mb-3 text-white"> Molding & Casting </h5>
                                         <p class="text-white"> Your piece has been formed in precious metal. </p>
                                </div>
                            

                                  <div class="row mt-4">
                                        <h5 class="mb-3 text-white"> Stone Setting </h5>
                                         <p class="text-white"> Each diamond is secured under microscope by our setters. </p>
                                     </div>


                                     <div class="row mt-4">
                                        <h5 class="mb-3 text-white"> Finishing & Polish </h5>
                                         <p class="text-white"> Surfaces refined, edges softened, brilliance elevated. </p>
                                     </div>
                                 </div>


                                 <div class="col-sm-6">
                                    <img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/generated/generated_6900da1d3cafb.png" alt="Ring" class="w-100">
                                </div>

   
 
                        </div>
                    </div>
                </div>
            </div>
        </div>




        <!-- Certification Modal -->
        <div class="modal fade" id="certificationModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100"> Certification </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-12 details-generate">
                                <div class="row mb-5 text-start">
                                        <h5 class="mb-3 text-white"> CERTIFICATE STATUS: <span class="ml-2"> Ongoing/Certified/failed </span> </h5>

                                    <h5 class="mb-3 text-white"> CERTIFICATE DETAILS: <span class="ml-2">Your certificate is being generated by...... </span> </h5>
                                    
                                </div>

                                <a href="#" class="btn-secondary text-white w-auto mx-auto mt-5"> View Certiication </a>
                                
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
