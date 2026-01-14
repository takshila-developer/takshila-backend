@extends('layouts.app')

@section('meta')
    @if ((request()->has('product') || request()->route('id')) && isset($data) && count($data) > 0)
        @php
            // Handle both ?product=ID and /community/{id} URL formats
            $productId = request()->get('product') ?? request()->route('id');
            $product = collect($data)->firstWhere('id', $productId);
        @endphp
        @if ($product)
            <!-- Open Graph Meta Tags for Facebook Sharing -->
            <title> Community Jewelry Marketplace – Share Designs & Earn | Takshila </title>
            <meta property="og:title" content="{{ $product['name'] ?? 'Product Details' }}">
            <meta property="og:description" content="{{ $product['description'] ?? 'Check out this amazing product!' }}">
            <meta property="og:image" content="{{ $product['image'] ?? asset('images/default-product.jpg') }}">
            <meta property="og:url" content="{{ url('/community/' . $product['id']) }}">
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="Takshila">

            <!-- Twitter Card Meta Tags -->
            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:title" content="{{ $product['name'] ?? 'Product Details' }}">
            <meta name="twitter:description" content="{{ $product['description'] ?? 'Check out this amazing product!' }}">
            <meta name="twitter:image" content="{{ $product['image'] ?? asset('images/default-product.jpg') }}">

            <!-- Additional Meta Tags -->
            <!-- <meta name="description" content="{{ $product['description'] ?? 'Check out this amazing product!' }}"> -->
            <meta name="description" content="Launch your jewelry brand with no upfront cost. Design pieces like rings, pendants, earrings, bracelets, or even cufflinks to sell and earn commissions on every sale, while our artisans handle production and delivery with transparent price breakdowns.">
            <!-- <meta name="keywords" content="jewelry, design, {{ $product['name'] ?? 'product' }}"> -->
             <meta name="keywords" content="jewelry community marketplace, sell jewelry designs online, launch jewelry brand, earn commission on jewelry, user-designed jewelry, social commerce jewelry, sell ring designs online, sell necklace designs online, sell earring designs online, sell bracelet designs online, sell cufflink designs online, design and sell jewelry, transparent pricing jewelry">
        @endif
    @endif
@endsection

@section('content')
    <style>
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background-color: #92918ed9;
            padding: 20px;
            border-radius: 29px;
            text-align: center;
            width: 100%;
            color: #fff;
            backdrop-filter: blur(6px);
            box-shadow: -2px -2px 5px rgb(146 145 145 / 70%), 2px 2px 5px rgba(0, 0, 0, 0.3);
        }

        .my-btn {
            background-color: #252525;
            padding: 15px;
            font-weight: 600;
            font-size: 19px;
            color: #fff;
        }

        /* Set the placeholder color for input fields inside the modal */
        .modal-content input::placeholder,
        .modal-content textarea::placeholder {
            color: #bbb;
            /* Choose your desired placeholder color */
            opacity: 1;
            /* Ensure full opacity for the placeholder */
        }

        /* Collapse toggle styling */
        .collapse-toggle {
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .collapse-toggle:hover {
            opacity: 0.8;
        }

        .collapse-toggle .collapse-icon {
            transition: transform 0.3s ease;
        }

        .collapse-toggle.collapsed .collapse-icon,
        .collapse-toggle[aria-expanded="false"] .collapse-icon {
            transform: rotate(-90deg);
        }

        .pricing-breakdown .collapse.show {
            display: block;
        }
    </style>
    <section class="pt-5 pb-5">
        <div class="container">
            <div class="row">


                <div class="col-sm-12 d-flex flex-wrap">

                    @if (count($data) > 0)
                        @foreach ($data as $item)
                            <div class="col-sm-3 px-2 width-box">
                                <div class="gallery-box-wp">
                                    <div class="w-100" style="height: auto; overflow: hidden;">
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#productDetailsModal"
                                            data-id="{{ $item['id'] }}">
                                            <img src="{{ $item['image'] ?? 'default.jpg' }}" class="img-fluid"
                                                style="width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                    </div>
                                    <div class="inner-overlay d-flex flex-wrap">
                                        <div class="col-sm-8 col-12">
                                            <h5 class="text-dark">{{ $item['name'] }} </h5>
                                            <h5 class="text-dark" style="font-weight: 400;"><i
                                                    class="fa fa-user-circle"></i>
                                                {{ $item['user_name'] }}</h5>
                                            <p class="text-dark mt-2"><strong></strong> {{ $item['description'] }}</p>
                                        </div>
                                        <div class="col-sm-4 col-12 text-sm-end text-center">
                                            <p class="fw-bold text-dark" style="font-size: 16px;"> ${{ $item['price'] }}
                                            </p>
                                            <button type="button" class="btn-secondary buy-btn"
                                                onclick="addToCartFromList({{ $item['id'] }})">Buy Now</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="col-12 text-center">
                            <div class="empty-state">
                                <i class="fa fa-image" style="font-size: 4rem; color: #ccc; margin-bottom: 1rem;"></i>
                                <h3 class="text-muted">No Community Products Yet</h3>
                                <p class="text-muted">Be the first to share your jewelry designs with the community!</p>
                                @auth
                                    <a href="{{ route('home') }}" class="btn btn-primary">Create Your First Design</a>
                                @else
                                    <a href="{{ route('login') }}" class="btn btn-primary">Login to Share Designs</a>
                                @endauth
                            </div>
                        </div>
                    @endif



                    @if (count($data) > 0)
                        <!-- Pagination -->
                        <div class="mt-4 text-center pignation-box mx-auto">
                            {{ $generatedImages->links('vendor.pagination.bootstrap-5') }}
                        </div>
                    @endif
                </div>




            </div>
        </div>
    </section>



    <!-- The Modal -->
    <div class="modal fade" id="productDetailsModal">
        <input type="hidden" id="modalProductId">

        <div class="modal-dialog modal-xl modal-dialog-centered jewelry-modal">
            <div class="modal-content">

                <button type="button" class="btn-close position-absolute top-0 end-0 m-2" data-bs-dismiss="modal"
                    style="z-index:1;"></button>

                <div class="modal-body p-3">
                    <div class="w-100 d-flex flex-wrap form-generate">
                        <div class="col-sm-7 col-12  border-right pe-sm-4">
                            <div class="row mb-3">
                                <div class="col-6 col-6 text-start">
                                    <h3 id="modalTitle" class="pro-title text-capitalize"></h3>
                                    <h5 class="text-white mb-0"><i class="fa fa-user-o me-2"></i><strong><span
                                                id="modalUserName" class="text-brown"></span>
                                        </strong></h5>
                                </div>
                                <div class="col-sm-6 col-6">
                                    <div class="mb-3">
                                        <div class="mb-1 text-brown text-end">
                                            <img src="{{ env('ASSET_URL') }}/assets/images/price-icon.png" width="38">
                                            <i class="fa fa-dollar-sign me-0"></i>
                                            <span id="modalPriceDisplay" class="fs19px">$0.00</span>
                                            <a class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip"
                                            aria-label="Final Price of your Design, calculated based the on materials and weights you selected."
                                            data-bs-original-title="Final Price of your Design, calculated based the on materials and weights you selected."><i
                                                class="fa fa-question"></i></a>
                                        </div>
                                        <hr class="text-white my-0 ms-auto" style="opacity: 0.8; height:2px; width:140px;">
                                        <div class="text-brown text-end">
                                            <img src="{{ env('ASSET_URL') }}/assets/images/discount-icon.png"
                                                width="38">
                                            <i class="fa fa-percentage me-0"></i>
                                            <span id="modalCommissionDisplay" class="fs17px">$0.00</span>
                                            <a class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip"
                                            aria-label="The Payout you’ll earn if someone buys your design, to start earning simple Post your Design on Community."
                                            data-bs-original-title="The Payout you’ll earn if someone buys your design, to start earning simple Post your Design on Community."><i
                                                class="fa fa-question"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <div class="row">
                                <div class="col-sm-6 col-12 details-generate">
                                    <table class="table table-dark">
                                        <tbody id="meta_data1"></tbody>
                                    </table>
                                </div>

                                <div class="col-sm-6 col-12 px-sm-1">
                                    <a href="" data-fancybox="gallery" data-caption=""><img src="" class="img-fluid img-generate" id="modalImage"></a>
                                    <!-- Disclaimer -->
                                    <p class="text-white mt-3 mb-0"
                                        style="font-size: 14px; line-height: 1.5; font-style: italic;">
                                        Wanna fine-tune your design? Checkout and Edit with our CAD team, see it in 3D, and
                                        approve every detail before we start casting.
                                    </p>
                                </div>

                            </div>
                            <div class="w-100 d-flex flex-wrap mt-5">
                                @auth

                                    <!-- Rating Section -->
                                    <div class="w-100 mb-3">
                                        <label class="fw-bold d-block text-white text-start border-bottom pb-2 mb-2">Rate this product (1-5):</label>
                                        <div class="d-flex align-items-center gap-3 flex-wrap">
                                            <div id="rating-stars" class="d-flex align-items-center">
                                                <i class="fa fa-star rating-star text-secondary" data-value="1"></i>
                                                <i class="fa fa-star rating-star text-secondary" data-value="2"></i>
                                                <i class="fa fa-star rating-star text-secondary" data-value="3"></i>
                                                <i class="fa fa-star rating-star text-secondary" data-value="4"></i>
                                                <i class="fa fa-star rating-star text-secondary" data-value="5"></i>
                                                <span id="selected-rating" class="ms-2 text-white">0/5</span>
                                            </div>
                                            <button class="btn buy-btn" id="submit-rating">Submit Rating</button>
                                        </div>
                                    </div>

                                    <!-- Comment Section -->
                                    <div class="w-100 mb-3">
                                        <label class="fw-bold d-block text-white text-start border-bottom pb-2 mb-2">Add a Comment:</label>
                                        <textarea id="comment-input" class="form-control review-textarea" placeholder="Write your comment here..." rows="3"></textarea>
                                        <button class="btn buy-btn mt-2 ms-auto" id="submit-comment">Submit Comment</button>
                                    </div>

                                    <div class="col-sm-2 col-4 my-auto">
                                        <h6 class="text-white mt-2 order-view">
                                            <button id="like-btn" class="btn btn-outline-danger ms-2">
                                                <i class="fa fa-heart"></i> <strong id="like-count">0</strong>
                                            </button>
                                        </h6>
                                    </div>

                                    <div class="col-sm-3 col-12 text-sm-end">
                                        <h6 class="text-white mt-2 order-view btn-primary w-auto d-inline-block px-2 py-1">
                                            <a id="facebookShareBtn" href="#" target="_blank"
                                                class="btn btn-primary me-2">
                                                <i class="fa fa-facebook"></i>
                                            </a>
                                            <!-- Small Icon-Only Copy Button -->
                                            <button id="copyLinkBtn" class="btn btn-light ps-2">
                                                <i class="fa fa-copy"></i>
                                            </button>
                                        </h6>
                                    </div>
                                @else
                                    <p class="text-white">Please <a href="{{ route('login') }}"
                                            class="text-lightgreen">login</a> to leave a comment.</p>
                                @endauth
                            </div>

                            <ul class="review-list mt-3"></ul>
                        </div>

                        <div class="col-sm-5 details-generate ps-sm-5 ps-0 pt-3">
                            <h2 class="text-white"><strong>Attributes </strong></h2>

                            <div class="mt-2 pb-2 w-100 text-start">
                                <h5 class="text-lightgreen fw-bold"> Details: </h5>
                                <p class="text-lightgreen fs15px mb-0" id="productDetailsText">
                                    Not provided
                                </p>
                            </div>
                            <div class="mt-2">
                                <div class="w-100 border rounded-5 edit_field_type p-3">
                                    <!-- Gold Type Radio Buttons -->
                                    <div class="mb-3 text-center">
                                        <label class="form-label text-white d-block mb-2">Gold Type</label>
                                        <div class="d-flex gap-3 justify-content-center">
                                            <label class="radio-container">Rose
                                                <input type="radio" name="modalGoldType" id="modalGoldTypeRose"
                                                    value="rose">
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">Yellow
                                                <input type="radio" name="modalGoldType" id="modalGoldTypeYellow"
                                                    value="yellow">
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">White
                                                <input type="radio" name="modalGoldType" id="modalGoldTypeWhite"
                                                    value="white">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Gold Karat Radio Buttons -->
                                    <div class="mb-3 text-center">
                                        <label class="form-label text-white d-block mb-2">Gold Karat</label>
                                        <div class="d-flex gap-3 justify-content-center">
                                            <label class="radio-container">10K
                                                <input type="radio" name="modalGoldKarat" id="modalGoldKarat10K"
                                                    value="10K">
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">14K
                                                <input type="radio" name="modalGoldKarat" id="modalGoldKarat14K"
                                                    value="14K">
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">18K
                                                <input type="radio" name="modalGoldKarat" id="modalGoldKarat18K"
                                                    value="18K">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Ring Size Select -->
                                        <div class="mb-3 text-center col-sm-6 col-12">
                                            <label for="modalRingSize" class="form-label text-white">Ring Size
                                                (US)</label>
                                            <select id="modalRingSize" name="modalRingSize" class="form-select w-100">
                                                <option value="">Select Ring Size</option>
                                                <script>
                                                    for (let i = 3; i <= 13.5; i += 0.5) {
                                                        let decimalValue = i.toFixed(1);
                                                        document.write(`<option value="${decimalValue}">${decimalValue}</option>`);
                                                    }
                                                </script>
                                            </select>
                                        </div>

                                        <!-- Diamond Shape Select -->
                                        <div class="mb-3 text-center col-sm-6 col-12">
                                            <label for="modalDiamondShape" class="form-label text-white">Diamond
                                                Shape</label>
                                            <select class="form-select w-100" id="modalDiamondShape"
                                                name="modalDiamondShape">
                                                <option value="">Select Diamond Shape</option>
                                                <option value="Round">Round</option>
                                                <option value="Princess">Princess</option>
                                                <option value="Emerald">Emerald</option>
                                                <option value="Oval">Oval</option>
                                                <option value="Marquise">Marquise</option>
                                                <option value="Cushion">Cushion</option>
                                                <option value="Radiant">Radiant</option>
                                                <option value="Pear">Pear</option>
                                                <option value="Asscher">Asscher</option>
                                                <option value="Heart">Heart</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Quality Range Slider -->
                                    <div class="mb-3 field-design text-center">
                                        <label for="modalQualityRange"
                                            class="form-label text-white d-block">Quality</label>
                                        <div class="rangeWrap">
                                            <input type="range" id="modalQualityRange" min="0" max="2"
                                                step="1" />
                                        </div>

                                        <!-- Slider labels -->
                                        <ul
                                            class="cut-range col-3 d-flex list-unstyled mt-2 pt-2 w-100 justify-content-between">
                                            <li>Good</li>
                                            <li>Premium</li>
                                            <li>Excellent</li>
                                        </ul>

                                        <!-- Hidden input for quality value -->
                                        <input type="hidden" name="modalQuality" id="modalQualityHidden"
                                            value="good">

                                        <span id="modalQualityValue" class="d-block value-design text-white mt-2"
                                            style="font-weight: 500;">Good</span>
                                    </div>

                                    <div class="row">
                                        <!-- Center Stone Carat Input -->
                                        <div class="mb-3 text-center col-sm-6 col-12">
                                            <label for="modalCenterStoneCarat" class="form-label text-white">Center Stone
                                                Carat</label>
                                            <input type="number" id="modalCenterStoneCarat" name="modalCenterStoneCarat"
                                                value="1" step="0.01" placeholder="e.g., 1.50"
                                                class="form-control number-field w-100" min="0.01" />
                                        </div>

                                        <!-- Total Carat Weight Input -->
                                        <div class="mb-3 text-center col-sm-6 col-12">
                                            <label for="modalTotalCaratWeight"
                                                class="form-label text-white d-flex align-items-center justify-content-center">
                                                Total Carat Weight
                                                <i class="fa fa-info-circle ms-2" data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    title="Total carat weight includes the center stone plus any additional stones. It cannot be smaller than the center stone weight."
                                                    style="cursor: help; font-size: 14px; color: #537d7f;"></i>
                                            </label>
                                            <input type="number" id="modalTotalCaratWeight" name="modalTotalCaratWeight"
                                                value="1" step="0.01" placeholder="e.g., 2.00"
                                                class="form-control number-field w-100" min="0.01" />
                                            <div id="totalCaratWeightErrorModal" class="text-danger mt-1"
                                                style="display: none;">
                                                Total carat weight can't be smaller than the Center stone weight, because it
                                                already counts the Center stone.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>







                            <div class="mt-5 w-100">
                                <button type="button" id="addToCartBtn" class="btn buy-btn mt-2 float-none"><svg
                                        xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                        fill="currentColor" class="bi bi-cart me-1" viewBox="0 0 16 16">
                                        <path
                                            d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2" />
                                    </svg><span class="align-middle"> Buy Now </span></button>
                            </div>
                            <!-- Dynamic Pricing Details -->
                            <div class="mt-4 pb-4 w-100 text-start" id="pricingDetails" style="display: none;">
                                <!-- <h5 class="text-lightgreen fw-bold"> Summary: </h5> -->

                                <!-- Selected Fields Summary - Hidden -->
                                <div class="mb-4" style="display: none;">
                                    <h6 class="text-white mb-3">Selected Configuration:</h6>
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white">Gold Type:</span>
                                                <span class="text-lightgreen" id="summaryGoldType">-</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white">Gold Karat:</span>
                                                <span class="text-lightgreen" id="summaryGoldKarat">-</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white">Ring Size:</span>
                                                <span class="text-lightgreen" id="summaryRingSize">-</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white">Diamond Shape:</span>
                                                <span class="text-lightgreen" id="summaryDiamondShape">-</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white">Quality:</span>
                                                <span class="text-lightgreen" id="summaryQuality">-</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white">Carat Weight:</span>
                                                <span class="text-lightgreen" id="summaryCaratWeight">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pricing Breakdown -->
                                          <h6 class="text-lightgreen fw-bold mb-3 fs-5 w-100 text-center">Pricing Breakdown:</h6>

                                    
                                <div class="pricing-breakdown">
                                     <!-- Final Price -->
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white fw-bold fs-5"> Price:</span>
                                                <span class="text-lightgreen fw-bold fs-5" id="totalPrice">$0.00</span>
                                            </div>

                                        <hr class="text-lightgreen my-3">

                                    <!-- Raw Material Section (Collapsible) -->
                                    <div class="mb-3">
                                        <button class="btn btn-link text-white p-0 w-100 text-start text-decoration-none d-flex justify-content-between align-items-center collapse-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#rawMaterialBreakdown" aria-expanded="false" aria-controls="rawMaterialBreakdown">
                                            <span class="text-white d-flex align-items-center">
                                                <span><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e1e1e1"><path d="M480-120 80-600l120-240h560l120 240-400 480Zm-95-520h190l-60-120h-70l-60 120Zm55 347v-267H218l222 267Zm80 0 222-267H520v267Zm144-347h106l-60-120H604l60 120Zm-474 0h106l60-120H250l-60 120Z"/></svg> Raw Material:</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-down ms-2 collapse-icon" viewBox="0 0 16 16">
                                                    <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                                </svg>
                                            </span>
                                            <span class="text-lightgreen" id="rawMaterialTotal">$0.00</span>
                                        </button>
                                        <div class="collapse" id="rawMaterialBreakdown">
                                            <div class="mt-2 px-3">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" id="qualityCostLabel" style="font-size: 0.9rem;">Diamond:</span>
                                                    <span class="text-lightgreen" id="qualityCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" style="font-size: 0.9rem;">Metal:</span>
                                                    <span class="text-lightgreen" id="metalCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" style="font-size: 0.9rem;">Rhodium:</span>
                                                    <span class="text-lightgreen" id="rodiumCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Crafting Charges Section (Collapsible) -->
                                    <div class="mb-3">
                                        <button class="btn btn-link text-white p-0 w-100 text-start text-decoration-none d-flex justify-content-between align-items-center collapse-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#craftingChargesBreakdown" aria-expanded="false" aria-controls="craftingChargesBreakdown">
                                            <span class="text-white d-flex align-items-center">
                                                <span><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e1e1e1"><path d="m80-160 400-640 400 640H80Zm144-80h512L480-650 224-240Zm256-205Z"/></svg> Crafting Charges:</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-down ms-2 collapse-icon" viewBox="0 0 16 16">
                                                    <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                                </svg>
                                            </span>
                                            <span class="text-lightgreen" id="craftingChargesTotal">$0.00</span>
                                        </button>
                                        <div class="collapse" id="craftingChargesBreakdown">
                                            <div class="mt-2 px-3">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" style="font-size: 0.9rem;">Working Charges:</span>
                                                    <span class="text-lightgreen" id="workingCharges" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" style="font-size: 0.9rem;">Diamond Setting:</span>
                                                    <span class="text-lightgreen" id="settingCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Designer Payout Section (Collapsible) -->
                                    <div class="mb-3">
                                        <button class="btn btn-link text-white p-0 w-100 text-start text-decoration-none d-flex justify-content-between align-items-center collapse-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#designerPayoutBreakdown" aria-expanded="false" aria-controls="designerPayoutBreakdown">
                                            <span class="text-white d-flex align-items-center">
                                                <span><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e1e1e1"><path d="M240-120q-45 0-89-22t-71-58q26 0 53-20.5t27-59.5q0-50 35-85t85-35q50 0 85 35t35 85q0 66-47 113t-113 47Zm0-80q33 0 56.5-23.5T320-280q0-17-11.5-28.5T280-320q-17 0-28.5 11.5T240-280q0 23-5.5 42T220-202q5 2 10 2h10Zm230-160L360-470l358-358q11-11 27.5-11.5T774-828l54 54q12 12 12 28t-12 28L470-360Zm-190 80Z"/></svg> Designer Payout:</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-down ms-2 collapse-icon" viewBox="0 0 16 16">
                                                    <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                                </svg>
                                            </span>
                                            <span class="text-lightgreen" id="designerPayoutTotal">$0.00</span>
                                        </button>
                                        <div class="collapse" id="designerPayoutBreakdown">
                                            <div class="mt-2 px-3">
                                                <div class="d-flex justify-content-between mb-2" id="royaltiesRow" style="display: none;">
                                                    <span class="text-white" style="font-size: 0.9rem;">Royalties:</span>
                                                    <span class="text-lightgreen" id="royaltiesCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" style="font-size: 0.9rem;">Commission:</span>
                                                    <span class="text-lightgreen" id="commissionCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Certification and Shipment Section (Collapsible) -->
                                    <div class="mb-3">
                                        <button class="btn btn-link text-white p-0 w-100 text-start text-decoration-none d-flex justify-content-between align-items-center collapse-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#certShipmentBreakdown" aria-expanded="false" aria-controls="certShipmentBreakdown">
                                            <span class="text-white d-flex align-items-center">
                                                <span><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e1e1e1"><path d="m387-412 35-114-92-74h114l36-112 36 112h114l-93 74 35 114-92-71-93 71ZM240-40v-309q-38-42-59-96t-21-115q0-134 93-227t227-93q134 0 227 93t93 227q0 61-21 115t-59 96v309l-240-80-240 80Zm240-280q100 0 170-70t70-170q0-100-70-170t-170-70q-100 0-170 70t-70 170q0 100 70 170t170 70ZM320-159l160-41 160 41v-124q-35 20-75.5 31.5T480-240q-44 0-84.5-11.5T320-283v124Zm160-62Z"/></svg> Certification and Shipment:</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-down ms-2 collapse-icon" viewBox="0 0 16 16">
                                                    <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                                </svg>
                                            </span>
                                            <span class="text-lightgreen" id="certShipmentTotal">$0.00</span>
                                        </button>
                                        <div class="collapse" id="certShipmentBreakdown">
                                            <div class="mt-2 px-3">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" style="font-size: 0.9rem;">Certification:</span>
                                                    <span class="text-lightgreen" id="certificationCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-white" style="font-size: 0.9rem;">Shipment inc. Insurance:</span>
                                                    <span class="text-lightgreen" id="shippingCost" style="font-size: 0.9rem;">$0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Platform Fee Section -->
                                    <div class="d-flex justify-content-between mb-3">
                                        <span class="text-white"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e1e1e1"><path d="M480-440q-58 0-99-41t-41-99q0-58 41-99t99-41q58 0 99 41t41 99q0 58-41 99t-99 41Zm0-80q25 0 42.5-17.5T540-580q0-25-17.5-42.5T480-640q-25 0-42.5 17.5T420-580q0 25 17.5 42.5T480-520Zm0 460L120-280v-400l360-220 360 220v400L480-60Zm0-93 147-91q-34-18-71.5-27t-75.5-9q-38 0-75.5 9T333-244l147 91ZM256-291q50-34 107-51.5T480-360q60 0 117 17.5T704-291l56-33v-311L480-806 200-635v311l56 33Zm224-189Z"/></svg> Platform Fee:</span>
                                        <span class="text-lightgreen" id="markupAmount">$0.00</span>
                                    </div>

                                   <!--  <hr class="text-lightgreen my-3">
                                    
                                      Final Price 
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white fw-bold">Price:</span>
                                        <span class="text-lightgreen fw-bold" id="totalPrice">$0.00</span>
                                    </div> -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!--<div class="modal-footer d-flex justify-content-center w-100 gap-2">-->

                <!--</div>-->

            </div>
        </div>
    </div>


    <!-- Modal On step Community  -->
    <div class="modal fade" id="stepcommunity" tabindex="-1" aria-labelledby="onloadModalLabel" aria-hidden="true">
        <div class="modal-dialog" style="max-width: 550px; transform: none;">
            <div class="modal-content p-0" style="overflow: hidden;">
                <!-- <div class="modal-header pt-2 pb-3 px-3"> -->
                <!-- <h5 class="modal-title" id="onloadModalLabel">Step Community </h5> -->
                <button type="button" class="btn-close" data-bs-dismiss="modal" style="margin-top: 10px;"></button>
                <!-- </div> -->
                <div class="modal-body d-flex flex-wrap p-0">
                    <img src="{{ env('ASSET_URL') }}/assets/images/community-banner.jpg" class="img-fluid">
                    <!-- <div class="col-sm-7 col-8 px-2">
                            <div class="gallery-box-wp">
                                <div class="w-100" style="height: 290px; overflow: hidden;">
                                    <a href="#" data-bs-toggle="modal" data-bs-target="#productDetailsModal"
                                        data-id="demo">
                                        <img src="{{ env('ASSET_URL') }}/assets/images/ring05.jpeg" class="img-fluid"
                                            style="width: 100%; height: 100%; object-fit: cover;">
                                    </a>
                                </div>
                                <div class="inner-overlay d-flex flex-wrap">
                                    <div class="col-sm-8">
                                        <h5 class="text-dark"> John Doe </h5>
                                        <h5 class="text-dark" style="font-weight: 400;"><i class="fa fa-user-circle"></i>
                                            Demo User </h5>
                                        <p class="text-dark mt-2"><strong></strong> Not Provided </p>
                                    </div>
                                    <div class="col-sm-4 text-end">
                                        <p class="fw-bold text-dark" style="font-size: 16px;"> $100 </p>
                                        <a href="#" class="btn-secondary buy-btn">Buy Now</a>
                                    </div>
                                </div>

                            </div>

                            <div class="text-tooltip mt-3 text-start px-2 step-two-tip position-relative">
                                <img src="{{ env('ASSET_URL') }}/assets/images/engage-icon.png" width="50"
                                    class="mb-1">
                                <h3> Engage & Inspect </h3>
                                <p> Click any piece to open its detail card, where you’ll see the prompt, materials, carat
                                    weight, and live price. Like or comment to give feedback and chat with the designer. </p>
                            </div>


                        </div>


                        <div class="col-sm-5 col-4">
                            <div class="text-tooltip mt-3 text-start px-2 step-one-tip position-relative">
                                <img src="{{ env('ASSET_URL') }}/assets/images/explore-icon.png" width="50"
                                    class="mb-1">
                                <h3> Explore & Share </h3>
                                <p> Browse the gallery to see designs posted by users. Generate new art with Takshila’s AI or
                                    upload your own via + Your Design—anything you publish appears instantly for the whole
                                    community to view. </p>
                            </div>

                            <div class="pt-3 pb-sm-3 pb-0 mt-sm-5 mt-0" style="height: 50px;"></div>
                            <div class="text-tooltip mt-sm-5 mt-0 text-start px-2 step-third-tip position-relative">
                                <img src="{{ env('ASSET_URL') }}/assets/images/reward-icon.png" width="50"
                                    class="mb-1">
                                <h3> Buy & Reward </h3>
                                <p> Love a design? Hit Buy Now to order it on the spot. Takshila handles all manufacturing with
                                    our artisan network, and the designer automatically earns royalties on every sale. </p>
                            </div>
                        </div> -->
                </div>
            </div>
        </div>
    </div>




    <!--gallery-->
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            // Flag to prevent double loading when programmatically opening modal
            let isProgrammaticallyOpening = false;

            // Function to update URL with product ID
            function updateURL(productId) {
                const newURL = `${window.location.origin}/community/${productId}`;
                console.log('Updating URL to:', newURL);
                window.history.pushState({
                    productId: productId
                }, '', newURL);
            }

            // Function to remove product from URL
            function removeProductFromURL() {
                const newURL = `${window.location.origin}/community`;
                window.history.pushState({}, '', newURL);
            }

            // Function to load product data and open modal
            function loadProductAndOpenModal(productId, shouldOpenModal = false) {
                console.log('== LOADING PRODUCT MODAL ==');
                console.log('Loading product data for ID:', productId, 'Should open modal:', shouldOpenModal);
                $("#modalProductId").val(productId);
                $("#checkoutLink").attr("href", `/checkout/${productId}`);

                $.ajax({
                    url: `/product-data/${productId}`,
                    method: "GET",
                    success: function(response) {
                        const {
                            product,
                            ratings,
                            comments,
                            likes,
                            user_liked,
                            slug
                        } = response;

                        const productPageUrl = `${window.location.origin}/community/${product.id}`;
                        const facebookShareUrl =
                            `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(productPageUrl)}`;
                        $("#facebookShareBtn").attr("href", facebookShareUrl);

                        $("#copyLinkBtn").on("click", function() {
                            navigator.clipboard.writeText(productPageUrl).then(() => {
                                Swal.fire({
                                    title: 'Success!',
                                    text: 'Product link copied to clipboard!',
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                });
                            }).catch(() => {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Failed to copy link.',
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            });
                        });
                        console.log('== PRODUCT DATA RECEIVED ==');
                        console.log('Full product object:', product);
                        console.log('Product attributes:', product.attributes);

                        // Store current product globally for calculation function
                        window.currentProduct = product;

                        // Populate product details
                        $("#modalTitle").text(product.name);
                        $("#modalImage").attr("src", product.image);
                        $("#modalImage").parent("a").attr("href", product.image);
                        $("#modalUserName").text(product.user.name);

                        // Populate price and commission display above image
                        console.log("Initial product price from API:", product.price);
                        console.log("Initial commission from product.attributes:", product.attributes
                            ?.commission);

                        $("#modalPriceDisplay").text(`$${product.price}`);
                        if (product.attributes && product.attributes.commission) {
                            $("#modalCommissionDisplay").text(`$${product.attributes.commission}`);
                        } else {
                            $("#modalCommissionDisplay").text("$0.00");
                        }

                        // Store initial values for comparison
                        window.initialPrice = product.price;
                        window.initialCommission = product.attributes?.commission || 0;

                        // Populate details text
                        console.log("Checking for details field:", product.details);
                        if (product.details) {
                            console.log("Details found:", product.details);
                            $("#productDetailsText").text(product.details);
                        } else {
                            console.log("No details found, showing 'Not provided'");
                            $("#productDetailsText").text("Not provided");
                        }

                        // Populate modal fields with product attributes
                        if (product.attributes) {
                            console.log("=== PRODUCT ATTRIBUTES FROM API ===");
                            console.log("Full attributes object:", product.attributes);
                            console.log("ringSize:", product.attributes.ringSize);
                            console.log("goldKarat:", product.attributes.goldKarat);
                            console.log("goldType:", product.attributes.goldType);
                            console.log("quality:", product.attributes.quality);
                            console.log("diamondShape:", product.attributes.diamondShape);
                            console.log("centerStoneCarat:", product.attributes.centerStoneCarat);
                            console.log("totalCaratWeight:", product.attributes.totalCaratWeight);
                            console.log("calculatedPrice:", product.attributes.calculatedPrice);
                            console.log("royalties:", product.attributes.royalties);
                            console.log("commission:", product.attributes.commission);

                            // Set ring size
                            if (product.attributes.ringSize) {
                                console.log("Setting ring size to:", product.attributes.ringSize);
                                $("#modalRingSize").val(product.attributes.ringSize);
                            }

                            // Set gold karat radio buttons
                            if (product.attributes.goldKarat) {
                                console.log("Setting gold karat to:", product.attributes.goldKarat);
                                $(`input[name="modalGoldKarat"][value="${product.attributes.goldKarat}"]`)
                                    .prop('checked', true);
                            }

                            // Set gold type radio buttons
                            if (product.attributes.goldType) {
                                console.log("Setting gold type to:", product.attributes.goldType);
                                $(`input[name="modalGoldType"][value="${product.attributes.goldType}"]`)
                                    .prop('checked', true);
                            }

                            // Set quality slider
                            if (product.attributes.quality) {
                                console.log("Setting quality to:", product.attributes.quality);
                                let qualityValue = 0; // Default to Good
                                if (product.attributes.quality == 'premium') qualityValue = 1;
                                if (product.attributes.quality == 'excellent') qualityValue = 2;

                                $("#modalQualityRange").val(qualityValue);
                                $("#modalQualityHidden").val(product.attributes.quality);
                                $("#modalQualityValue").text(product.attributes.quality.charAt(0)
                                    .toUpperCase() + product.attributes.quality.slice(1));
                            }

                            // Set diamond shape
                            if (product.attributes.diamondShape) {
                                console.log("Setting diamond shape to:", product.attributes
                                    .diamondShape);
                                $("#modalDiamondShape").val(product.attributes.diamondShape);
                            }

                            // Set center stone carat
                            if (product.attributes.centerStoneCarat) {
                                console.log("Setting center stone carat to:", product.attributes
                                    .centerStoneCarat);
                                $("#modalCenterStoneCarat").val(product.attributes.centerStoneCarat);
                            }

                            // Set total carat weight
                            if (product.attributes.totalCaratWeight) {
                                console.log("Setting total carat weight to:", product.attributes
                                    .totalCaratWeight);
                                $("#modalTotalCaratWeight").val(product.attributes.totalCaratWeight);
                            }

                            // Trigger REAL-TIME calculation after populating fields
                            setTimeout(() => {
                                console.log(
                                    "=== TRIGGERING CALCULATION WITH POPULATED FORM VALUES ==="
                                );
                                console.log("Gold Type:", $(
                                    'input[name="modalGoldType"]:checked').val());
                                console.log("Gold Karat:", $(
                                    'input[name="modalGoldKarat"]:checked').val());
                                console.log("Ring Size:", $("#modalRingSize").val());
                                console.log("Quality:", $("#modalQualityHidden").val());
                                console.log("Diamond Shape:", $("#modalDiamondShape").val());
                                console.log("Center Stone Carat:", $("#modalCenterStoneCarat")
                                    .val());
                                console.log("Total Carat Weight:", $("#modalTotalCaratWeight")
                                    .val());

                                // Calculate with the populated form values
                                calculateModalPricing();
                            }, 1000); // Increased timeout to ensure ALL fields are populated
                        }

                        let attributesData;
                        try {
                            attributesData = typeof response.product.attributes == "string" ?
                                JSON.parse(response.product.attributes) :
                                response.product.attributes;

                            // Generate HTML for attributes table - show only relevant attributes in specific order
                            let attributesHtml = "";

                            // Define the order to match right side attributes
                            const attributeOrder = [
                                'goldType',
                                'goldKarat',
                                'ringSize',
                                'diamondShape',
                                'quality',
                                'centerStoneCarat',
                                'totalCaratWeight'
                            ];

                            // Add attributes in the specified order
                            attributeOrder.forEach(key => {
                                if (attributesData[key] && key !== 'prompt') {
                                    // Format the key for display
                                    let displayKey = key.charAt(0).toUpperCase() + key.slice(1);
                                    if (key === 'centerStoneCarat') displayKey =
                                        'Center Stone Carat';
                                    if (key === 'totalCaratWeight') displayKey =
                                        'Total Carat Weight';
                                    if (key === 'goldType') displayKey = 'Gold Type';
                                    if (key === 'goldKarat') displayKey = 'Gold Karat';
                                    if (key === 'ringSize') displayKey = 'Ring Size';
                                    if (key === 'diamondShape') displayKey = 'Diamond Shape';

                                    attributesHtml +=
                                        `<tr><td>${displayKey}</td><td>${attributesData[key]}</td></tr>`;
                                }
                            });

                            $("#meta_data1").html(attributesHtml);
                        } catch (e) {
                            console.error("Error parsing attributes:", e);
                            $("#attributes").html(
                                '<tr><td colspan="2">Failed to load attributes</td></tr>');
                        }

                        // Update ratings and comments separately
                        const reviewList = $(".review-list").empty();
                        const hasRatings = ratings && ratings.length > 0;
                        const hasComments = comments && comments.length > 0;
                        
                        // Display ratings
                        if (hasRatings) {
                            ratings.forEach(rating => {
                                // Convert 1-10 rating back to 1-5 stars for display
                                const starRating = rating.rating ? Math.round(parseFloat(rating.rating) / 2) : 0;
                                const ratingDisplay = rating.rating ? `<span class="badge bg-warning text-dark ms-2">${parseFloat(rating.rating).toFixed(1)}/10</span>` : '';
                                const starsDisplay = '<div class="me-2">' + '<i class="fa fa-star text-warning"></i>'.repeat(starRating) + '</div>';
                                reviewList.append(`
                                    <li class="mb-3 p-3 border-bottom">
                                        <div class="d-flex align-items-center mb-2 justify-content-start">
                                            <strong class="me-2 text-white">${rating.user.name}</strong>
                                            ${starsDisplay}
                                            ${ratingDisplay}
                                        </div>
                                        ${rating.comment ? `<p class="text-white mb-0 text-start">${rating.comment}</p>` : ''}
                                        <small class="text-muted">${rating.created_at}</small>
                                    </li>
                                `);
                            });
                        }
                        
                        // Display comments
                        if (hasComments) {
                            comments.forEach(comment => {
                                reviewList.append(`
                                    <li class="mb-3 p-3 border-bottom">
                                        <div class="d-flex align-items-center mb-2 justify-content-start">
                                            <strong class="me-2 text-white">${comment.user.name}</strong>
                                            <small class="text-muted ms-2">Comment</small>
                                        </div>
                                        <p class="text-white mb-0 text-start">${comment.comment}</p>
                                        <small class="text-muted">${comment.created_at}</small>
                                    </li>
                                `);
                            });
                        }
                        
                        if (!hasRatings && !hasComments) {
                            reviewList.append(
                                '<li class="text-muted text-start p-3">No ratings or comments yet.</li>');
                        }

                        // Likes UI
                        $("#like-count").text(likes);
                        const $btn = $("#like-btn");
                        const $icon = $btn.find("i");

                        // Set like UI
                        if (user_liked) {
                            $btn.removeClass("btn-outline-danger").addClass("btn-danger");
                            $icon.removeClass("fa-heart-o").addClass("fa-heart");
                        } else {
                            $btn.removeClass("btn-danger").addClass("btn-outline-danger");
                            $icon.removeClass("fa-heart").addClass("fa-heart-o");
                        }

                        // Open modal if requested (for URL-based loading)
                        if (shouldOpenModal) {
                            console.log('Opening modal after data load');
                            isProgrammaticallyOpening = true;
                            var modal = new bootstrap.Modal(document.getElementById(
                                "productDetailsModal"));
                            modal.show();
                            // Reset flag after a short delay
                            setTimeout(() => {
                                isProgrammaticallyOpening = false;
                            }, 100);
                        }
                    },
                    error: function() {
                        alert("Error loading product data.");
                    }
                });
            }

            // Check if there's a product ID in the URL on page load
            const urlParams = new URLSearchParams(window.location.search);
            const productIdFromQuery = urlParams.get('product');
            const pathSegments = window.location.pathname.split('/');
            const productIdFromPath = pathSegments[pathSegments.length - 1] !== 'community' ? pathSegments[
                pathSegments.length - 1] : null;
            const productIdFromURL = productIdFromQuery || productIdFromPath;

            if (productIdFromURL && !isNaN(productIdFromURL)) {
                console.log('Product ID found in URL:', productIdFromURL);
                // Small delay to ensure page is fully loaded
                setTimeout(() => {
                    console.log('Starting URL-based modal load for product:', productIdFromURL);
                    loadProductAndOpenModal(productIdFromURL, true); // Open modal for URL-based loading
                }, 100);
            }

            // Handle browser back/forward buttons
            window.addEventListener('popstate', function(event) {
                const urlParams = new URLSearchParams(window.location.search);
                const productIdFromQuery = urlParams.get('product');
                const pathSegments = window.location.pathname.split('/');
                const productIdFromPath = pathSegments[pathSegments.length - 1] !== 'community' ?
                    pathSegments[pathSegments.length - 1] : null;
                const productId = productIdFromQuery || productIdFromPath;

                if (productId && !isNaN(productId)) {
                    // Product ID in URL, open modal
                    loadProductAndOpenModal(productId, true);
                } else {
                    // No product ID in URL, close modal if open
                    const modal = bootstrap.Modal.getInstance(document.getElementById(
                        "productDetailsModal"));
                    if (modal) {
                        modal.hide();
                    }
                }
            });

            // When the modal opens
            $("#productDetailsModal").on("show.bs.modal", function(event) {
                // Skip if we're programmatically opening the modal
                if (isProgrammaticallyOpening) {
                    console.log('Skipping modal show event - programmatically opened');
                    return;
                }

                var triggerElement = $(event.relatedTarget);
                var productId = triggerElement.data("id");

                console.log('Modal opening for product ID:', productId);

                // Update URL with product ID
                updateURL(productId);

                // Load product data and open modal
                loadProductAndOpenModal(productId);
            });

            // When the modal closes, clean up the URL
            $("#productDetailsModal").on("hidden.bs.modal", function() {
                removeProductFromURL();
            });


            // Submit Rating (1-5 stars converted to 1-10, no comment required)
            $("#submit-rating").click(function() {
                var productId = $("#modalProductId").val();
                var selectedRating = $(".rating-star.text-warning").length;

                if (selectedRating == 0) {
                    alert("Please select a rating before submitting.");
                    return;
                }

                // Convert 1-5 star rating to 1-10 scale (multiply by 2)
                var ratingValue = selectedRating * 2;

                $.ajax({
                    url: `/product/${productId}/engage`,
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        type: "rating",
                        rating: ratingValue
                    },
                    success: function(response) {
                        if (response.success) {
                            $(".rating-star").removeClass("text-warning");
                            $("#selected-rating").text("0/5");
                            
                            // Reload product data to show updated ratings
                            loadProductAndOpenModal(productId, false);
                            
                            alert("Rating submitted successfully!");
                        } else {
                            alert("Error submitting rating: " + (response.message || "Unknown error"));
                        }
                    },
                    error: function(xhr) {
                        const errorMsg = xhr.responseJSON?.message || "Error submitting rating.";
                        alert(errorMsg);
                    }
                });
            });

            // Submit Comment (no rating required)
            $("#submit-comment").click(function() {
                var productId = $("#modalProductId").val();
                var commentText = $("#comment-input").val().trim();

                if (!commentText) {
                    alert("Please enter a comment before submitting.");
                    return;
                }

                $.ajax({
                    url: `/product/${productId}/engage`,
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        type: "comment",
                        comment: commentText
                    },
                    success: function(response) {
                        if (response.success) {
                            $("#comment-input").val("");
                            
                            // Add the new comment to the list
                            const comment = response.data.comment;
                            $(".review-list").prepend(`
                                <li class="mb-3 p-3 border-bottom">
                                    <div class="d-flex align-items-center mb-2 justify-content-start">
                                        <strong class="me-2 text-white">${comment.user.name}</strong>
                                        <small class="text-muted ms-2">Comment</small>
                                    </div>
                                    <p class="text-white mb-0 text-start">${comment.comment}</p>
                                </li>
                            `);
                        } else {
                            alert("Error submitting comment: " + (response.message || "Unknown error"));
                        }
                    },
                    error: function(xhr) {
                        const errorMsg = xhr.responseJSON?.message || "Error submitting comment.";
                        alert(errorMsg);
                    }
                });
            });

            // Like toggle
            $("#like-btn").click(function() {
                const productId = $("#modalProductId").val();
                const $btn = $(this);
                const $icon = $btn.find("i");
                const $likeCount = $("#like-count");

                $.ajax({
                    url: `/product/${productId}/engage`,
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        type: "like"
                    },
                    success: function(response) {
                        if (response.success) {
                            const liked = response.data.liked;
                            
                            if (liked) {
                                $icon.removeClass("fa-heart-o").addClass("fa-heart");
                                $btn.removeClass("btn-outline-danger").addClass("btn-danger");
                            } else {
                                $icon.removeClass("fa-heart").addClass("fa-heart-o");
                                $btn.removeClass("btn-danger").addClass("btn-outline-danger");
                            }

                            $likeCount.text(response.data.likes_count);
                        } else {
                            alert("Error toggling like: " + (response.message || "Unknown error"));
                        }
                    },
                    error: function(xhr) {
                        const errorMsg = xhr.responseJSON?.message || "Error toggling like.";
                        alert(errorMsg);
                    }
                });
            });




            // Star Rating Hover Effect
            $(".rating-star").hover(
                function() {
                    var ratingValue = $(this).data("value");
                    $(".rating-star").each(function() {
                        $(this).toggleClass("text-warning", $(this).data("value") <= ratingValue);
                    });
                },
                function() {
                    $(".rating-star").each(function() {
                        $(this).toggleClass("text-warning", $(this).data("value") <= $(
                            ".rating-star.text-warning").length);
                    });
                }
            );

            // Select Rating
            $(".rating-star").click(function() {
                var ratingValue = $(this).data("value");
                $(".rating-star").each(function() {
                    $(this).toggleClass("text-warning", $(this).data("value") <= ratingValue);
                });
                $("#selected-rating").text(`${ratingValue}/5`);
            });

            // Facebook Share Button
            $("#facebookShareBtn").click(function(e) {
                e.preventDefault();
                const productId = $("#modalProductId").val();
                const shareUrl = "{{ url('/community') }}/" + productId;
                const facebookShareUrl = "https://www.facebook.com/sharer/sharer.php?u=" +
                    encodeURIComponent(shareUrl);
                window.open(facebookShareUrl, '_blank', 'width=600,height=400');
            });

            // Copy Link Button
            $("#copyLinkBtn").click(function() {
                const productId = $("#modalProductId").val();
                const productUrl = "{{ url('/community') }}/" + productId;

                // Create a temporary input element
                const tempInput = document.createElement('input');
                tempInput.value = productUrl;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);

                // Show feedback
                const $btn = $(this);
                const originalHtml = $btn.html();
                $btn.html('<i class="fa fa-check"></i>');
                $btn.addClass('btn-success').removeClass('btn-light');

                setTimeout(() => {
                    $btn.html(originalHtml);
                    $btn.addClass('btn-light').removeClass('btn-success');
                }, 2000);
            });

            // Function to add to cart with current modal values
            function addToCart() {
                // Check if user is authenticated
                @auth
                // Validate carat weights before proceeding
                const validation = window.jewelryCalculator.validateCaratWeightsForSubmission(
                    "modalCenterStoneCarat",
                    "modalTotalCaratWeight"
                );

                if (!validation.valid) {
                    Swal.fire({
                        title: "Validation Error",
                        text: validation.message,
                        icon: "error",
                        confirmButtonText: "OK",
                    });
                    return;
                }

                const productId = $("#modalProductId").val();
                const ringSize = $("#modalRingSize").val();
                const goldKarat = $('input[name="modalGoldKarat"]:checked').val();
                const goldType = $('input[name="modalGoldType"]:checked').val();
                const quality = $("#modalQualityHidden").val();
                const diamondShape = $("#modalDiamondShape").val();
                const centerStoneCarat = $("#modalCenterStoneCarat").val();
                const totalCaratWeight = $("#modalTotalCaratWeight").val();

                const cartData = {
                    product_id: productId,
                    goldType: goldType,
                    goldKarat: goldKarat,
                    ringSize: ringSize,
                    quality: quality,
                    diamondShape: diamondShape,
                    centerStoneCarat: centerStoneCarat,
                    totalCaratWeight: totalCaratWeight,
                    _token: "{{ csrf_token() }}"
                };

                $.ajax({
                    url: "/cart/add",
                    method: "POST",
                    data: cartData,
                    success: function(response) {
                        if (response.success) {
                            // Redirect to checkout page
                            window.location.href = "/checkout";
                        } else {
                            alert("Error adding to cart: " + response.message);
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON || {};
                        alert("Error adding to cart: " + (response.message || "Unknown error"));
                    }
                });
            @else
                // User is not authenticated, redirect to login with return URL
                const currentUrl = window.location.href;
                const loginUrl = "{{ route('login') }}?redirect=" + encodeURIComponent(currentUrl);
                window.location.href = loginUrl;
            @endauth
        }


        // Dynamic Pricing Calculation for Modal
        function calculateModalPricing() {
            const ringSize = $("#modalRingSize").val();
            const goldKarat = $('input[name="modalGoldKarat"]:checked').val();
            const goldType = $('input[name="modalGoldType"]:checked').val();
            const quality = $("#modalQualityHidden").val();
            const diamondShape = $("#modalDiamondShape").val();
            const centerStoneCarat = parseFloat($("#modalCenterStoneCarat").val()) || 1.0;
            const totalCaratWeight = parseFloat($("#modalTotalCaratWeight").val()) || 1.0;

            console.log("Calculation inputs:", {
                ringSize,
                goldKarat,
                goldType,
                quality,
                diamondShape,
                centerStoneCarat,
                totalCaratWeight
            });

            // Check if all required fields are filled
            if (!ringSize || !goldKarat || !goldType || !quality) {
                console.log("Missing required fields, hiding pricing details");
                console.log("Field values:", {
                    ringSize,
                    goldKarat,
                    goldType,
                    quality
                });
                $("#pricingDetails").hide();
                return;
            }

            console.log("Using carat weight:", totalCaratWeight);

            // Prepare calculation data
            const calculationData = {
                ringSize: ringSize,
                goldKarat: goldKarat,
                goldType: goldType,
                totalCaratWeight: totalCaratWeight,
                quality: quality
            };

            console.log("Sending calculation data:", calculationData);

            // Add product_id to get royalties
            const productId = window.currentProduct ? window.currentProduct.id : null;

            console.log("=== CALCULATION REQUEST ===");
            console.log("Product ID:", productId);
            console.log("Product Attributes:", window.currentProduct?.attributes);
            console.log("Stored calculatedPrice:", window.currentProduct?.attributes?.calculatedPrice);
            console.log("Stored royalties:", window.currentProduct?.attributes?.royalties);
            console.log("Stored total:", window.currentProduct?.attributes?.total);

            // Make AJAX call to calculate pricing
            $.ajax({
                url: "/calculate-price",
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    product_id: productId,
                    ...calculationData
                },
                success: function(response) {
                    console.log("=== PRICING CALCULATION RESPONSE ===");
                    console.log("Full response:", response);
                    console.log("Base totalPrice:", response.totalPrice);
                    console.log("Royalties:", response.royalties);
                    console.log("totalPriceWithRoyalties:", response.totalPriceWithRoyalties);
                    console.log("Commission:", response.commission);
                    console.log("Initial Price (from API):", window.initialPrice);
                    console.log("Initial Commission (from API):", window.initialCommission);

                    if (response.success) {
                        // Update selected configuration summary
                        $("#summaryGoldType").text(goldType ? goldType.charAt(0).toUpperCase() +
                            goldType.slice(1) + ' Gold' : '-');
                        $("#summaryGoldKarat").text(goldKarat || '-');
                        $("#summaryRingSize").text(ringSize || '-');
                        $("#summaryDiamondShape").text(diamondShape || '-');
                        $("#summaryQuality").text(quality ? quality.charAt(0).toUpperCase() +
                            quality.slice(1) : '-');
                        $("#summaryCaratWeight").text(
                            `${centerStoneCarat} / ${totalCaratWeight} carat`);

                        // Calculate Raw Material Total (Diamond + Metal + Rhodium)
                        const rawMaterialTotal = response.qualityCost + response.metalCost + (response.rodiumCost || 0);
                        $("#rawMaterialTotal").text("$" + rawMaterialTotal.toFixed(2));
                        
                        // Update Raw Material breakdown
                        $("#qualityCostLabel").text(`Diamond (${totalCaratWeight} carat):`);
                        $("#qualityCost").text("$" + response.qualityCost.toFixed(2));
                        $("#metalCost").text("$" + response.metalCost.toFixed(2));
                        $("#rodiumCost").text("$" + (response.rodiumCost || 0).toFixed(2));

                        // Calculate Crafting Charges Total (Working Charges + Diamond Setting only, excluding royalties)
                        const craftingChargesTotal = response.workingChargesCost + response.diamondSettingCost;
                        $("#craftingChargesTotal").text("$" + craftingChargesTotal.toFixed(2));
                        
                        // Update Crafting Charges breakdown
                        $("#workingCharges").text("$" + response.workingChargesCost.toFixed(2));
                        $("#settingCost").text("$" + response.diamondSettingCost.toFixed(2));



                        // Calculate Designer Payout Total (Royalties + Commission)
                        const royalties = response.royalties || 0;
                        const commission = response.commission || 0;
                        const designerPayoutTotal = royalties + commission;
                        $("#designerPayoutTotal").text("$" + designerPayoutTotal.toFixed(2));

                        // Display Platform Fee (30% markup)
                        const markupAmount = (response.markupAmount - commission) || 0;
                        $("#markupAmount").text("$" + markupAmount.toFixed(2));
                        
                        // Update Designer Payout breakdown
                        if (royalties > 0) {
                            $("#royaltiesCost").text("$" + royalties.toFixed(2));
                            $("#royaltiesRow").show();
                        } else {
                            $("#royaltiesRow").hide();
                        }
                        $("#commissionCost").text("$" + commission.toFixed(2));

                        // Calculate Certification and Shipment Total
                        const certShipmentTotal = response.certificationCost + response.shipmentCost;
                        $("#certShipmentTotal").text("$" + certShipmentTotal.toFixed(2));
                        
                        // Update Certification and Shipment breakdown
                        $("#certificationCost").text("$" + response.certificationCost.toFixed(2));
                        $("#shippingCost").text("$" + response.shipmentCost.toFixed(2));

                        // Use totalPriceWithRoyalties for the final total
                        const finalTotal = response.totalPriceWithRoyalties || response.totalPrice;
                        $("#totalPrice").text("$" + finalTotal.toFixed(2));

                        console.log("=== PRICE COMPARISON ===");
                        console.log("Calculated Final Total:", finalTotal);
                        console.log("Difference from initial:", (finalTotal - window.initialPrice)
                            .toFixed(2));
                        console.log("Commission difference:", (response.commission - window
                            .initialCommission).toFixed(2));

                        // Update price and commission display above image
                        $("#modalPriceDisplay").text("$" + finalTotal.toFixed(2));
                        $("#modalCommissionDisplay").text("$" + response.commission.toFixed(2));

                        // Show pricing details
                        console.log("Showing pricing details");
                        $("#pricingDetails").show();
                    } else {
                        console.error("Pricing calculation failed:", response.error);
                        $("#pricingDetails").hide();
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX error:", error);
                    $("#pricingDetails").hide();
                }
            });
        }

        // Bind change events to all modal form fields
        $(document).on('change input',
            "#modalRingSize, #modalDiamondShape, #modalCenterStoneCarat, #modalTotalCaratWeight",
            function() {
                calculateModalPricing(); // Update pricing breakdown
            });

        // Bind change events to radio buttons
        $(document).on('change', 'input[name="modalGoldKarat"], input[name="modalGoldType"]', function() {
            calculateModalPricing(); // Update pricing breakdown
        });

        // Quality slider functionality
        $(document).on('input', "#modalQualityRange", function() {
            const value = parseInt($(this).val());
            let qualityText = 'Good';
            let qualityValue = 'good';

            if (value == 1) {
                qualityText = 'Premium';
                qualityValue = 'premium';
            } else if (value == 2) {
                qualityText = 'Excellent';
                qualityValue = 'excellent';
            }

            $("#modalQualityHidden").val(qualityValue);
            $("#modalQualityValue").text(qualityText);

            calculateModalPricing(); // Update pricing breakdown
        });

        // Bind Buy Now button click event
        $(document).on('click', '#addToCartBtn', function() {
            addToCart();
        });

        // Add carat weight validation for modal inputs
        $(document).on('input', '#modalCenterStoneCarat, #modalTotalCaratWeight', function() {
            window.jewelryCalculator.validateCaratWeights(
                "modalCenterStoneCarat",
                "modalTotalCaratWeight",
                "totalCaratWeightErrorModal"
            );
        });
        });
    </script>

    <!-- Script for list page Buy Now buttons -->
    <script>
        function addToCartFromList(productId) {
            @auth
            const cartData = {
                product_id: productId,
                _token: "{{ csrf_token() }}"
            };

            $.ajax({
                url: "/cart/add",
                method: "POST",
                data: cartData,
                success: function(response) {
                    if (response.success) {
                        window.location.href = "/checkout";
                    } else {
                        alert("Error adding to cart: " + response.message);
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON || {};
                    alert("Error adding to cart: " + (response.message || "Unknown error"));
                }
            });
        @else
            // User is not authenticated, redirect to login with return URL
            const currentUrl = window.location.href;
            const loginUrl = "{{ route('login') }}?redirect=" + encodeURIComponent(currentUrl);
            window.location.href = loginUrl;
        @endauth
        }
    </script>


    <script>
        document.addEventListener("DOMContentLoaded", function() {
            if (!localStorage.getItem("modalShown")) {
                var modal = new bootstrap.Modal(document.getElementById("stepcommunity"));
                modal.show();
                localStorage.setItem("modalShown", "true");
            }
        });

        // Disable tour guide on community page to prevent errors
        window.addEventListener('DOMContentLoaded', function() {
            if (typeof tourguide !== 'undefined') {
                tourguide = null;
            }
        });

        // Override tourguide to prevent errors
        if (typeof Tourguide !== 'undefined') {
            Tourguide = function() {
                this.start = function() {
                    console.log('Tour guide disabled on community page');
                };
            };
        }

        // The jewelry calculator will handle all quality options loading and validation
        // No additional setup needed here as it auto-initializes for community page
    </script>


     <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    </script>
    
@endsection
