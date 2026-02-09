@extends('layouts.app')

<title> AI Designer – Create Custom Jewelry (Rings, Pendants & Earrings) | Takshila </title>
     <meta name="description" content="Takshila’s AI Designer turns your ideas into custom jewelry designs – enter a text or image prompt and watch your dream piece (whether a ring, pendant, earring, or any other jewelry) come to life with AI. Enjoy transparent price breakdowns and even witness the crafting process as your design becomes reality.">
     <meta name="keywords" content="AI jewelry designer, AI jewelry generator, text-to-jewelry design, custom ring design AI, Custom pendant design AI, custom necklace design AI, custom earring design AI, generative AI jewelry, personalized jewelry design online, AI jewelry design tool, transparent pricing jewelry
">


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
            box-shadow: -1px 1px 1px 4px #585653;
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

        .textarea-home {
            background: none !important;
            border: 0px;
            color: #d1ffff;
            outline: none;
        }
        .closepanel {
            visibility: hidden;
            height: 0;
        }
        .append-filter {
            width: 100%;
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            border-radius: 30px 30px;
            border: 0px;
            padding: 12px;
            margin-top: -14px;
            margin-bottom: 14px;
            display: none;
        }
    </style>




    <section class="border-top tools-top border-dark">
        <div class="container-fluid">

            <div class="row">
                <div class="col-sm-3 px-sm-2 tools-box-side pt-3">
                    <!-- <button class="close-sidebar position-absolute">X</button> -->
                    <a href="https://takshila.co" target="_blank" class="d-sm-block d-none text-center mx-auto mb-2 mt-2"><img
                            src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png" width="70"></a>
                    <form id="ringForm1" class="p-2"
                        data-tour="step: 1; title: Choose Your Materials; content: Use the left column to pick your metal, diamond shape, carat weight, ring size, and quality grade. The live price bar in the upper-right updates instantly - including the commission you’ll earn if you share the design with the TAKSHILA community.">
                        <div for="goldType" class="form-label text-white d-block">
                            <input type="hidden" id="mainTotalPriceValue" name="mainTotalPriceValue" value="">
                            <input type="hidden" id="mainCommissionValue" name="mainCommissionValue" value="">
                            <!-- Metal Options -->
                            <div class="form-section mt-2">

                                <h2 class="fw-bold text-white h5 mb-2 text-left text-gradiant font-montserrat-alt">Metal
                                    Options
                                </h2>
                                <div class="row">
                                    <div class="col-sm-12">
                                        <div class="mb-2 field-design">
                                            <label for="metalType" class="form-label text-white d-block">Metal Type</label>
                                            <label class="radio-container">Gold
                                                <input type="radio" name="metalType" value="gold" checked>
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">Silver
                                                <input type="radio" name="metalType" value="silver">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>
                                    <div id="goldOptionsSection" class="col-sm-12">
                                        <div class="row">
                                            <div class="col-sm-12 col-6 pe-sm-2 pe-0">
                                                <div class="mb-2 field-design">
                                                    <label for="goldType" class="form-label text-white d-block">Type</label>
                                                    <label class="radio-container">Rose
                                                        <input type="radio" name="goldType" value="rose" checked>
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">Yellow
                                                        <input type="radio" name="goldType" value="yellow">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">White
                                                        <input type="radio" name="goldType" value="white">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-sm-12 col-6 ps-sm-3 ps-0">
                                                <div class="mb-2 field-design">
                                                    <label for="goldKarat" class="form-label text-white d-block">Karat</label>
                                                    <label class="radio-container">10K
                                                        <input type="radio" name="goldKarat" value="10K" checked>
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">14K
                                                        <input type="radio" name="goldKarat" value="14K">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">18K
                                                        <input type="radio" name="goldKarat" value="18K">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-12">
                                        <div class="mb-2">
                                            <label for="ringSize" class="form-label text-white">Ring Size (US)</label>
                                            <select id="ringSize" name="ringSize" class="form-select">
                                                <script>
                                                    for (let i = 3; i <= 13.5; i += 0.5) {
                                                        let decimalValue = i.toFixed(1);
                                                        document.write(`<option value="${decimalValue}">${decimalValue}</option>`);
                                                    }
                                                </script>
                                            </select>

                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Stone Options -->
                            <div class="form-section mt-2">
                                <h2 class="fw-bold text-white h5 mb-2 text-gradiant font-montserrat-alt text-left">Stone
                                    Options</h2>
                                <div class="row">
                                    <div class="col-sm-12">
                                        <div class="mb-2 field-design">
                                            <label for="stoneType" class="form-label text-white d-block">Stone Type</label>
                                            <label class="radio-container">Diamond
                                                <input type="radio" name="stoneType" value="diamond" checked>
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">Moissanite
                                                <input type="radio" name="stoneType" value="moissanite">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 pe-2">
                                        <div class="mb-2">

                                            <label for="diamondShape" class="form-label text-white">Shape</label>
                                            <select class="icon-imgs form-select" id="diamondShape" name="diamondShape">
                                                <option value="Round"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/round1.png">Round
                                                </option>
                                                <option value="Princess"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/princess1.png">Princess
                                                </option>
                                                <option value="Emerald"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/emerald1.png">Emerald
                                                </option>
                                                <option value="Oval"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/oval1.png">Oval</option>
                                                <option value="Marquise"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/marquise1.png">Marquise
                                                </option>
                                                <option value="Cushion"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/cushion1.png">Cushion
                                                </option>
                                                <option value="Radiant"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/radiant1.png">Radiant
                                                </option>
                                                <option value="Pear"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/pear1.png">Pear</option>
                                                <option value="Asscher"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/asscher1.png">Asscher
                                                </option>
                                                <option value="Heart"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/heart1.png">Heart
                                                </option>

                                            </select>

                                        </div>
                                    </div>
                                    <div class="col-sm-12" id="qualitySection">
                                        <div class="mb-2 field-design">
                                            <label for="qualityRange" class="form-label text-white d-block">
                                                Quality
                                            </label>
                                            <div class="rangeWrap">
                                                <input type="range" list="qualityTicks" id="qualityRange"
                                                    min="0" max="2" step="1" />
                                            </div>

                                            <!-- Slider labels (will be updated with price dynamically) -->
                                            <ul id="qualityLabels"
                                                class="cut-range col-3 d-flex list-unstyled mt-2 pt-2 w-100 justify-content-between">
                                                <li>Good</li>
                                                <li>Premium</li>
                                                <li>Excellent</li>
                                            </ul>

                                            <!-- Hidden input so the form submits the actual quality (good/premium/excellent) -->
                                            <input type="hidden" name="quality" id="qualityHidden" value="good">

                                            <span id="qualityValue" class="d-block value-design text-white mt-2"
                                                style="font-weight: 500;">Good</span>
                                        </div>
                                    </div>


                                    <div class="col-sm-12 col-6 pe-2">
                                        <div class="mb-2">
                                            <label for="centerStoneCarat" class="form-label text-white">Center Stone
                                                Carat</label>
                                            <input type="number" id="centerStoneCarat" name="centerStoneCarat"
                                                value="1" step="0.01" placeholder="e.g., 1.50"
                                                class="form-control number-field" min="0.01" />
                                        </div>
                                    </div>
                                    <div class="col-sm-12 col-6 ps-2">
                                        <div class="mb-sm-2 mb-5">
                                            <label for="totalCaratWeight"
                                                class="form-label text-white d-flex align-items-center">
                                                Total Carat Weight
                                                <i class="fa fa-info-circle ms-2" id="totalCaratWeightInfo"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Total carat weight includes the center stone plus any additional stones. It cannot be smaller than the center stone weight."
                                                    style="cursor: help; font-size: 14px; color: #537d7f;"></i>
                                            </label>
                                            <input type="number" id="totalCaratWeight" name="totalCaratWeight"
                                                value="1" step="0.01" placeholder="e.g., 2.00"
                                                class="form-control number-field" min="0.01" />
                                            <div id="totalCaratWeightError" class="text-danger mt-1"
                                                style="display: none;">
                                                Total carat weight can't be smaller than the Center stone weight, because it
                                                already counts the Center stone.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                    <button class="append-filter"> Selection Panel </button>
                </div>

                <div class="col-sm-2"></div>


                <div class="col-sm-10 col-12 pt-2 pb-3 pe-sm-4 ai-right-generate" style="padding-left: 1%;">
                    <!-- <button class="show-sidebar"><i class="fa fa-long-arrow-right"></i></button> -->
                    <!--<h1 class="text-center mb-4 text-white fw-bold typewriter">-->
                    <!--    Generate Your Ring Image with Ai <br>-->
                    <!--</h1>-->

                    <!--<div class="w-100 pb-2 d-flex flex-wrap">-->
                    <!--    <div class="col-sm-9 col-9 right-home-sec">-->
                    <!--        <nav class="navbar navbar-expand-sm pt-1 pb-1">-->

                    <!--            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"-->
                    <!--                data-bs-target="#collapsibleNavbar">-->
                    <!--                <span class="navbar-toggler-icon"></span>-->
                    <!--            </button>-->
                    <!--            <div class="collapse navbar-collapse justify-content-center" id="collapsibleNavbar">-->
                    <!--                <ul class="navbar-nav text-white">-->
                    <!--                    <li class="nav-item">-->
                    <!--                        <a class="nav-link" href="{{ url('/') }}"> Home </a>-->
                    <!--                    </li>-->
                    <!--                    <li class="nav-item">-->
                    <!--                        <a class="nav-link" href="https://takshila.co/collections/all"-->
                    <!--                            > Catelog </a>-->
                    <!--                    </li>-->
                    <!--                    <li class="nav-item">-->
                    <!--                        <a class="nav-link" href="{{ url('/community') }}"> Community </a>-->
                    <!--                    </li>-->

                    <!--                    <li class="nav-item">-->
                    <!--                        <a class="nav-link" href="{{ url('/my-activity') }}"> My Activity-->
                    <!--                        </a>-->
                    <!--                    </li>-->
                    <!--                    <li class="nav-item">-->
                    <!--                        <a class="nav-link" href="#"> Contact </a>-->
                    <!--                    </li>-->
                    <!--                    <li class="nav-item me-2"><a class="nav-link text-white post-btn" href="#"> AI Generator </a>-->
                    <!--                    </li>-->
                    <!--                     <li class="nav-item"><a class="nav-link text-white post-btn"-->
                    <!--                            data-bs-toggle="modal" data-bs-target="#postDesignModal">Post Design </a>-->
                    <!--                    </li>-->
                    <!--                </ul>-->
                    <!--            </div>-->
                    <!--        </nav>-->
                    <!--    </div>-->
                    <!--    <div class="col-sm-3 col-3 top-text justify-content-center mt-auto mb-auto">-->
                    <!--        <div class="d-flex justify-content-end">-->
                    <!--            <div class="dropdown">-->
                    <!--                <button type="button" class="btn btn-primary dropdown-toggle m-0" data-bs-toggle="dropdown">-->
                    <!--                    <i class="fa fa-user-circle"></i>-->
                    <!--                </button>-->
                    <!--                <ul class="dropdown-menu">-->
                    <!--                    <li><a class="dropdown-item" href="{{ url('/my-activity') }}">My Activity</a></li>-->
                    <!--                    <li><a class="dropdown-item" href="#">Profile Setting </a></li>-->
                    <!--                    <li>-->
                    <!--                        <form action="{{ route('logout') }}" method="POST" class="d-inline">-->
                    <!--                            @csrf-->
                    <!--                            <button type="submit" class="btn btn-link h5 text-white m-0"-->
                    <!--                                style="text-decoration: none;">-->
                    <!--                                Logout-->
                    <!--                            </button>-->
                    <!--                        </form>-->
                    <!--                    </li>-->
                    <!--                </ul>-->
                    <!--            </div>-->
                    <!--            <span class="text-white svg-upg">-->

                    <!--                <div class="box-switch ms-3">-->
                    <!--                    <div class="switch"></div>-->
                    <!--                </div>-->
                    <!--        </div>-->

                    <!--    </div>-->

                    <!--</div>-->

                    <div class="d-flex justify-content-center align-items-center pt-3">
                        <div class="row w-100 justify-content-center">
                            <div class="col-sm-9 col-12">
                                <div class="w-100 mt-1 d-flex flex-wrap border rounded-3 p-3 chat-box"
                                    data-tour="step: 2; title: Describe & Generate; content: In the center panel, type your vision—style, motifs, any details you love—then hit Generate. The AI instantly renders a visual of your ring just below the prompt area.">
                                    <div class="col-sm-12 col-12 pe-sm-2 text-end"
                                        style="border-color: #494949 !important;">
                                        <textarea id="ringDesign" placeholder="Prompt your Jewelry Design details here…" class="w-100 text-field-sec"></textarea>

                                        <button type="submit" id="generate-image" class="ms-auto generate-btn"> Generate
                                        </button>
                                    </div>
                                    <!--<div class="col-sm-1 col-2">-->
                                    <!--    <div class="w-100">-->
                                    <!--        <button class="w-100 text-white border-0 cc-btn">CC</button>-->
                                    <!--        <button class="w-100 text-white border-0 mt-3 cc-btn">BP</button>-->
                                    <!--    </div>-->
                                    <!--</div>-->
                                </div>
                            </div>
                            <div class="col-sm-3 col-12 mt-sm-0 mt-4">
                                <div class="w-100 mt-1 d-flex flex-wrap border rounded-3 p-3 chat-box text-center">
                                    <div class="col-sm-11 pe-sm-3 light-box" style="border-color: #494949 !important;">
                                        <h4 class="text-gradiant font-montserrat-alt fw-bold">Jewelry Calculator </h4>
                                        <div class="div-wrapper">
                                            <div class="text-dark mt-2"><img
                                                    src="{{ env('ASSET_URL') }}/assets/images/price-icon.png"
                                                    width="38px"> <span class="mainTotalPriceValue"></span> <a
                                                    class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip"
                                                    title="Final Price of your Design, calculated based the on materials and weights you selected."><i
                                                        class="fa fa-question"></i></a> </div>
                                            <div class="text-dark mt-1"><img
                                                    src="{{ env('ASSET_URL') }}/assets/images/discount-icon.png"
                                                    width="38px"> <span class="mainCommissionValue"></span> <a
                                                    class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip"
                                                    title="The Payout you’ll earn if someone buys your design, to start earning simple Post your Design on Community."><i
                                                        class="fa fa-question"></i></a></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <style>
                        /* Dark background and center content */

                        /* Error styling for input validation */
                        .form-control.error {
                            border: 2px solid #dc3545 !important;
                            box-shadow: 0 0 5px rgba(220, 53, 69, 0.3) !important;
                            transition: border-color 0.3s ease, box-shadow 0.3s ease;
                        }

                        .form-control.error:focus {
                            border-color: #dc3545 !important;
                            box-shadow: 0 0 8px rgba(220, 53, 69, 0.4) !important;
                        }

                        /* Tooltip styling */
                        [data-bs-toggle="tooltip"] {
                            cursor: help;
                        }

                        /* Loader container */
                        .loader-container {
                            width: 100%;
                            height: 100%;
                            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);

                            display: flex;
                            justify-content: center;
                            align-items: center;
                            position: relative;
                            overflow: visible;
                        }

                        /* Ring wrapper for floating */
                        .ring-wrapper {
                            position: relative;
                            width: 140px;
                            height: 140px;
                            border-radius: 50%;
                            animation: floatSpin 5s ease-in-out infinite;
                            transform-style: preserve-3d;
                        }

                        /* Thin 3D ring layered band */
                        .ring {
                            position: relative;
                            width: 140px;
                            height: 140px;
                            border-radius: 50%;
                            box-shadow:
                                inset 0 0 8px 5px #b4b4b4,
                                inset 0 0 0px 7px #7f7f7f,
                                inset 0 0 0px 12px #d0d0d0,
                                0 0 30px 0px rgba(255, 255, 255, 0.15);
                            background:
                                radial-gradient(circle at center,
                                    transparent 58%,
                                    #1b1b1b 60%,
                                    #3c3c3c 70%,
                                    #909090 85%,
                                    #cfcfcf 93%,
                                    #9e9e9e 95%);
                            overflow: visible;
                            filter: drop-shadow(0 4px 6px rgba(255, 255, 255, 0.1));
                        }

                        /* Diamond stone on top center */
                        .diamond {
                            position: absolute;
                            top: -20px;
                            left: 50%;
                            width: 35px;
                            height: 35px;
                            background:
                                linear-gradient(135deg, #e6f0f7, #9aaab9);
                            clip-path: polygon(50% 0%,
                                    90% 25%,
                                    90% 70%,
                                    50% 100%,
                                    10% 70%,
                                    10% 25%);
                            box-shadow:
                                0 0 18px rgba(255, 255, 255, 0.95),
                                inset 0 0 8px rgba(255, 255, 255, 0.7),
                                0 0 14px rgba(170, 200, 240, 0.75);
                            filter: drop-shadow(0 0 12px #bbd7f5);
                            transform: translateX(-50%);
                            z-index: 10;
                        }

                        /* Ring + diamond float and spin animation */
                        @keyframes floatSpin {

                            0%,
                            100% {
                                transform: rotateX(25deg) rotateY(0deg) translateY(0);
                                animation-timing-function: ease-in-out;
                            }

                            50% {
                                transform: rotateX(25deg) rotateY(180deg) translateY(-8px);
                                animation-timing-function: ease-in-out;
                            }
                        }
                    </style>





                    <div class="row mt-3 ps-3" id="output"
                        data-tour="step: 3; title: Review, Buy, or Upload; content: Click any generated (or previous) image to view its full specs, prompt, and price. Give a Name to your design, to make it truly yours, Press Buy Now to begin checkout or choose + Your Design ">


                        <!-- Jewelry Images -->
                        <div class="col-sm-3 col-12 px-2 d-none" id="loader">
                            <div class="gallery-box-wp">
                                <div class="w-100" style="height: 292px; overflow: hidden;">
                                    <div class="loader-container" role="img"
                                        aria-label="Thin layered 3D jewelry ring loading animation">
                                        <div class="ring-wrapper">
                                            <div class="ring"></div>
                                            <div class="diamond"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @if (count($data) > 0)
                            @foreach ($data as $item)
                                <div class="col-sm-3 col-12 px-1">
                                    <div class="gallery-box-wp">
                                        <div class="w-100" style="height: 100%; overflow: hidden;">
                                            <a href="#" data-bs-toggle="modal"
                                                data-bs-target="#productDetailsModal" data-id="{{ $item['id'] }}">
                                                <img src="{{ $item['image_1'] ?? env('ASSET_URL') . '/assets/images/no-image.jpeg' }}"
                                                    class="img-fluid"
                                                    style="width: 100%; height: 100%; object-fit: cover;object-position: top;">
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="col-12 col-12 text-center">
                                <div class="empty-state">
                                    <i class="fa fa-image" style="font-size: 4rem; color: #ccc; margin-bottom: 1rem;"></i>
                                    <h3 class="text-muted">No Designs Yet</h3>
                                    <p class="text-muted">Start creating your first jewelry design!</p>
                                    <button class="btn btn-primary" onclick="generateImage()">Create Your First
                                        Design</button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        </div>
    </section>




    @include('components.product-detail-modal')









    <script src="{{ env('ASSET_URL') }}/assets/js/generate-image.js"></script>
    <script src="https://unpkg.com/@dotlottie/player-component@2.7.12/dist/dotlottie-player.mjs" type="module"></script>

    <dotlottie-player src="" background="transparent" speed="1" style="width: 300px; height: 300px" loop
        autoplay></dotlottie-player>
@endsection

@section('script')
    {{--
<script src="{{ env('ASSET_URL') }}/assets/js/custom.js"></script> --}}

    <script>
        $(document).ready(function() {
            $("#productDetailsModal").on("shown.bs.modal", function(event) {

                var triggerElement = $(event.relatedTarget);
                var productId = triggerElement.data("id");

                $("#modalProductId").val(productId);

                // Reset name input to non-editable state
                $('#jewelryNameInput').removeClass('editable').prop('readonly', true);
                $('#editNameBtn').removeClass('active');

                // Reset details textarea to non-editable state
                $('#jewelryDetailsInput').removeClass('editable').prop('readonly', true);
                $('#editDetailsBtn').removeClass('active');

                // Reset tags display
                $('#productTagsDisplay').empty();

                // Disable Update button initially
                $('#saveJewelryInfoBtn').prop('disabled', true);

                // Store original name value for comparison
                window.originalNameValue = '';

                // Reset Buy Now button state
                const $buyNowBtn = $('#homePageBuyNowBtn');
                $buyNowBtn.html(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-cart me-1" viewBox="0 0 16 16"><path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2" /></svg><span class="align-middle"> Buy Now </span>'
                    )
                    .prop('disabled', false);

                $.ajax({
                    url: `/product-data/${productId}`,
                    method: "GET",
                    success: function(response) {
                        console.log("=== HOME PAGE PRODUCT DATA ===");
                        console.log("Full response:", response);

                        const product = response.product;

                        // Populate product details
                        $("#modalImage").attr("src", product.image);
                        $("#modalImage").parent("a").attr("href", product.image);
                        // Show placeholder if name is empty or 'N/A', otherwise show the name
                        const productName = (product.name && product.name !== 'N/A' && product
                            .name.trim() !== '') ? product.name : '';
                        $("#jewelryNameInput").val(productName);
                        // Store original name value for comparison
                        window.originalNameValue = productName;
                        $("#modalUserName").text(product.user?.name ?? 'Unknown User');

                        // Populate price and commission display (calculated price from product)
                        console.log("Product price:", product.price);
                        console.log("Product commission:", product.attributes?.commission);

                        $("#modalPriceDisplay").text(`$${product.price}`);
                        if (product.attributes && product.attributes.commission) {
                            $("#modalCommissionDisplay").text(
                                `$${product.attributes.commission}`);
                        } else {
                            $("#modalCommissionDisplay").text("$0.00");
                        }

                        // Populate details field
                        if (product.details && product.details.trim() !== '') {
                            console.log("Details found in product:", product.details);
                            $("#jewelryDetailsInput").val(product.details);
                            $("#jewelryDetailsInput").attr('placeholder',
                                'Enter details (optional)');
                        } else {
                            console.log("No details found in product");
                            $("#jewelryDetailsInput").val('');
                            $("#jewelryDetailsInput").attr('placeholder',
                                'Description Not Provided');
                        }

                        // Populate tags below image
                        displayProductTags(product.tags || []);


                        let attributesData;

                        try {
                            attributesData = typeof product.attributes == "string" ?
                                JSON.parse(product.attributes) :
                                product.attributes;

                            // Filter out calculated price and other pricing fields from display
                            const fieldsToHide = [
                                // Old pricing fields
                                'calculatedPrice', 'commission', 'qualityCost',
                                'metalCost', 'workingChargesCost', 'diamondSettingCost',
                                'certificationCost', 'shipmentCost', 'total', 'royalties',

                                // New pricing fields (from meta_data)
                                'mainTotalPriceValue', 'mainCommissionValue', 'price',

                                // Internal fields
                                'customPrompt', 'prompt', 'description', 'ringDesign'
                            ];


                            // Generate HTML for attributes table - excluding pricing fields
                            let attributesHtml = "";
                            Object.entries(attributesData).forEach(([key, value]) => {
                                // Skip pricing and internal fields
                                if (!fieldsToHide.includes(key)) {
                                    // Format key to be more readable
                                    let displayKey = key
                                        .replace(/([A-Z])/g, ' $1')
                                        .replace(/^./, str => str.toUpperCase())
                                        .replace(/\b\w/g, l => l.toUpperCase());

                                    attributesHtml +=
                                        `<tr><td><strong>${displayKey}</strong></td><td>${value}</td></tr>`;
                                }
                            });

                            $("#meta_data").html(attributesHtml);

                            // Populate selection panel fields from attributes if available
                            if (attributesData) {
                                // Set gold type
                                if (attributesData.goldType) {
                                    $(`input[name="homePageGoldType"][value="${attributesData.goldType}"]`)
                                        .prop('checked', true);
                                }

                                // Set gold karat
                                if (attributesData.goldKarat) {
                                    $(`input[name="homePageGoldKarat"][value="${attributesData.goldKarat}"]`)
                                        .prop('checked', true);
                                }

                                // Set ring size
                                if (attributesData.ringSize) {
                                    $("#homePageRingSize").val(attributesData.ringSize);
                                }

                                // Set diamond shape
                                if (attributesData.diamondShape) {
                                    $("#homePageDiamondShape").val(attributesData.diamondShape);
                                }

                                // Set quality slider
                                if (attributesData.quality) {
                                    let qualityValue = 0; // Default to Good
                                    if (attributesData.quality == 'premium') qualityValue = 1;
                                    if (attributesData.quality == 'excellent') qualityValue = 2;
                                    $("#homePageQualityRange").val(qualityValue);
                                    $("#homePageQualityValue").val(attributesData.quality);
                                }

                                // Set center stone carat
                                if (attributesData.centerStoneCarat) {
                                    $("#homePageCenterStoneCarat").val(attributesData
                                        .centerStoneCarat);
                                }

                                // Set total carat weight
                                if (attributesData.totalCaratWeight) {
                                    $("#homePageTotalCaratWeight").val(attributesData
                                        .totalCaratWeight);
                                }
                            }

                            // Calculate pricing after populating fields (if function exists)
                            if (typeof calculateHomePageModalPricing === 'function') {
                                setTimeout(function() {
                                    calculateHomePageModalPricing();
                                }, 500);
                            }

                            // Show appropriate community button based on is_community_uploaded
                            const isCommunityUploaded = product.is_community_uploaded ?? false;
                            if (isCommunityUploaded) {
                                $("#community-button").hide();
                                $("#remove-community-button").show();
                            } else {
                                $("#community-button").show();
                                $("#remove-community-button").hide();
                            }

                        } catch (e) {
                            console.error("Error parsing attributes:", e);
                            $("#meta_data").html(
                                '<tr><td colspan="2">Failed to load attributes</td></tr>');
                        }
                    },

                    error: function() {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Failed to load product data. Please try again.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });

            // Home Page Buy Now - Add to cart with selected values from selection panel
            $('#homePageBuyNowBtn').on('click', function() {
                const productId = $("#modalProductId").val();
                const jewelryName = $("#jewelryNameInput").val()?.trim() || '';

                if (!productId) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Product ID is missing.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                // Validate product name
                if (!jewelryName || jewelryName === '' || jewelryName === 'N/A') {
                    Swal.fire({
                        title: 'Validation Error',
                        text: 'Please assign a name to your product before purchasing.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                // Validate carat weights before proceeding
                if (window.jewelryCalculator && typeof window.jewelryCalculator
                    .validateCaratWeightsForSubmission === 'function') {
                    const validation = window.jewelryCalculator.validateCaratWeightsForSubmission(
                        "homePageCenterStoneCarat",
                        "homePageTotalCaratWeight"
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
                } else {
                    // Fallback validation
                    const centerStone = parseFloat($("#homePageCenterStoneCarat").val()) || 0;
                    const totalCarat = parseFloat($("#homePageTotalCaratWeight").val()) || 0;

                    if (totalCarat > 0 && centerStone > 0 && totalCarat < centerStone) {
                        Swal.fire({
                            title: "Validation Error",
                            text: "Total carat weight can't be smaller than the Center stone weight, because it already counts the Center stone.",
                            icon: "error",
                            confirmButtonText: "OK",
                        });
                        return;
                    }
                }

                // Collect selected values from selection panel
                const ringSize = $("#homePageRingSize").val();
                const metalType = $('input[name="homePageMetalType"]:checked').val() || 'gold';
                const stoneType = $('input[name="homePageStoneType"]:checked').val() || 'diamond';
                const goldKarat = $('input[name="homePageGoldKarat"]:checked').val();
                const goldType = $('input[name="homePageGoldType"]:checked').val();
                const quality = $("#homePageQualityValue").val();
                const diamondShape = $("#homePageDiamondShape").val();
                const centerStoneCarat = $("#homePageCenterStoneCarat").val();
                const totalCaratWeight = $("#homePageTotalCaratWeight").val();

                console.log("=== BUY NOW CLICKED ===");
                console.log("Product ID:", productId);
                console.log("Selected values:", {
                    ringSize,
                    metalType,
                    stoneType,
                    goldKarat,
                    goldType,
                    quality,
                    diamondShape,
                    centerStoneCarat,
                    totalCaratWeight
                });

                // Show loading state
                const $btn = $(this);
                const originalText = $btn.html();
                $btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Adding to cart...')
                    .prop('disabled', true);

                // Add to cart with selected values from selection panel
                const cartData = {
                    product_id: productId,
                    metalType: metalType,
                    stoneType: stoneType,
                    ringSize: ringSize,
                    quality: quality,
                    diamondShape: diamondShape,
                    centerStoneCarat: centerStoneCarat,
                    totalCaratWeight: totalCaratWeight,
                    _token: "{{ csrf_token() }}"
                };
                
                // Add gold-specific fields only if metal type is gold
                if (metalType === 'gold') {
                    cartData.goldType = goldType;
                    cartData.goldKarat = goldKarat;
                }

                $.ajax({
                    url: "/cart/add",
                    method: "POST",
                    data: cartData,
                    success: function(response) {
                        console.log("Cart add response:", response);
                        if (response.success) {
                            // Redirect to checkout
                            console.log("Redirecting to checkout...");
                            window.location.href = "/checkout";
                        } else {
                            $btn.html(originalText).prop('disabled', false);
                            Swal.fire({
                                title: 'Error',
                                text: response.message || 'Failed to add to cart',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    },
                    error: function(xhr) {
                        $btn.html(originalText).prop('disabled', false);
                        const response = xhr.responseJSON || {};
                        console.error("Cart add error:", response);
                        Swal.fire({
                            title: 'Error',
                            text: response.message ||
                                'Failed to add to cart. Please try again.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });

            // Edit name button handler
            $('#editNameBtn').on('click', function(e) {
                e.preventDefault();
                const $input = $('#jewelryNameInput');
                const $btn = $(this);

                // Toggle editable state
                if ($input.hasClass('editable')) {
                    $input.removeClass('editable').prop('readonly', true);
                    $btn.removeClass('active');
                } else {
                    $input.addClass('editable').prop('readonly', false).focus();
                    $btn.addClass('active');
                    // Select all text for easy editing
                    $input.select();
                }
            });

            // Check if name is modified and has content to enable/disable Update button
            function checkNameForUpdate() {
                const currentName = $('#jewelryNameInput').val().trim();
                const originalName = window.originalNameValue || '';
                const $updateBtn = $('#saveJewelryInfoBtn');

                // Enable button if:
                // 1. Name is modified (different from original) AND has content
                // 2. Or if original was empty and now has content
                if ((currentName !== originalName && currentName !== '') ||
                    (originalName === '' && currentName !== '')) {
                    $updateBtn.prop('disabled', false);
                } else {
                    $updateBtn.prop('disabled', true);
                }
            }

            // Listen for changes in name input
            $(document).on('input', '#jewelryNameInput', function() {
                checkNameForUpdate();
            });

            // Edit details button handler
            $('#editDetailsBtn').on('click', function(e) {
                e.preventDefault();
                const $textarea = $('#jewelryDetailsInput');
                const $btn = $(this);

                // Toggle editable state
                if ($textarea.hasClass('editable')) {
                    $textarea.removeClass('editable').prop('readonly', true);
                    $btn.removeClass('active');
                } else {
                    $textarea.addClass('editable').prop('readonly', false).focus();
                    $btn.addClass('active');
                }
            });

            // Quality slider functionality for home page modal
            $(document).on('input', "#homePageQualityRange", function() {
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

                $("#homePageQualityValue").val(qualityValue);
                calculateHomePageModalPricing(); // Update pricing breakdown
            });

            // Add carat weight validation for home page modal inputs
            $(document).on('input', '#homePageCenterStoneCarat, #homePageTotalCaratWeight', function() {
                if (window.jewelryCalculator && typeof window.jewelryCalculator.validateCaratWeights ===
                    'function') {
                    window.jewelryCalculator.validateCaratWeights(
                        "homePageCenterStoneCarat",
                        "homePageTotalCaratWeight",
                        "homePageTotalCaratWeightError"
                    );
                } else {
                    // Fallback validation if jewelryCalculator is not available
                    const centerStone = parseFloat($("#homePageCenterStoneCarat").val()) || 0;
                    const totalCarat = parseFloat($("#homePageTotalCaratWeight").val()) || 0;

                    if (totalCarat > 0 && centerStone > 0 && totalCarat < centerStone) {
                        $("#homePageTotalCaratWeightError").show();
                    } else {
                        $("#homePageTotalCaratWeightError").hide();
                    }
                }
                calculateHomePageModalPricing(); // Update pricing breakdown
            });

            // Dynamic Pricing Calculation for Home Page Modal
            function calculateHomePageModalPricing() {
                const ringSize = $("#homePageRingSize").val();
                const metalType = $('input[name="homePageMetalType"]:checked').val() || 'gold';
                const stoneType = $('input[name="homePageStoneType"]:checked').val() || 'diamond';
                const goldKarat = $('input[name="homePageGoldKarat"]:checked').val();
                const goldType = $('input[name="homePageGoldType"]:checked').val();
                const quality = $("#homePageQualityValue").val();
                const diamondShape = $("#homePageDiamondShape").val();
                const centerStoneCarat = parseFloat($("#homePageCenterStoneCarat").val()) || 1.0;
                const totalCaratWeight = parseFloat($("#homePageTotalCaratWeight").val()) || 1.0;

                console.log("Home Page Calculation inputs:", {
                    ringSize,
                    metalType,
                    stoneType,
                    goldKarat,
                    goldType,
                    quality,
                    diamondShape,
                    centerStoneCarat,
                    totalCaratWeight
                });

                // Check if all required fields are filled
                if (!ringSize || !stoneType) {
                    console.log("Missing required fields, hiding pricing details");
                    $("#homePagePricingDetails").hide();
                    return;
                }
                
                // For diamond stone type, check quality
                if (stoneType === 'diamond' && !quality) {
                    console.log("Missing quality field, hiding pricing details");
                    $("#homePagePricingDetails").hide();
                    return;
                }
                
                // For gold, check gold-specific fields
                if (metalType === 'gold' && (!goldKarat || !goldType)) {
                    console.log("Missing gold fields, hiding pricing details");
                    $("#homePagePricingDetails").hide();
                    return;
                }

                console.log("Using carat weight:", totalCaratWeight);

                // Prepare calculation data
                const calculationData = {
                    ringSize: ringSize,
                    metalType: metalType,
                    stoneType: stoneType,
                    totalCaratWeight: totalCaratWeight,
                    quality: quality
                };
                
                // Add gold-specific fields only if metal type is gold
                if (metalType === 'gold') {
                    calculationData.goldKarat = goldKarat;
                    calculationData.goldType = goldType;
                }

                console.log("Sending calculation data:", calculationData);

                // Get product ID from modal
                const productId = $("#modalProductId").val();

                console.log("=== HOME PAGE CALCULATION REQUEST ===");
                console.log("Product ID:", productId);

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
                        console.log("=== HOME PAGE PRICING CALCULATION RESPONSE ===");
                        console.log("Full response:", response);

                        if (response.success) {
                            // Update pricing breakdown
                            $("#homePageQualityCost").text("$" + response.qualityCost.toFixed(2));
                            $("#homePageMetalCost").text("$" + response.metalCost.toFixed(2));
                            $("#homePageWorkingCharges").text("$" + response.workingChargesCost.toFixed(
                                2));
                            $("#homePageSettingCost").text("$" + response.diamondSettingCost.toFixed(
                                2));
                            $("#homePageCertificationCost").text("$" + response.certificationCost
                                .toFixed(2));
                            $("#homePageShippingCost").text("$" + response.shipmentCost.toFixed(2));

                            // Update quality cost label with actual carat weight
                            $("#homePageQualityCostLabel").text(
                                `Quality Cost (${totalCaratWeight} carat):`);

                            // Show royalties if present
                            if (response.royalties && response.royalties > 0) {
                                $("#homePageRoyaltiesCost").text("$" + response.royalties.toFixed(2));
                                $("#homePageRoyaltiesRow").show();
                            } else {
                                $("#homePageRoyaltiesRow").hide();
                            }

                            // Use totalPriceWithRoyalties for the final total
                            const finalTotal = response.totalPriceWithRoyalties || response.totalPrice;
                            $("#homePageTotalPrice").text("$" + finalTotal.toFixed(2));

                            // Update price and commission display above image
                            $("#modalPriceDisplay").text("$" + finalTotal.toFixed(2));
                            $("#modalCommissionDisplay").text("$" + response.commission.toFixed(2));

                            // Show pricing details
                            console.log("Showing pricing details");
                            $("#homePagePricingDetails").show();
                        } else {
                            console.error("Pricing calculation failed:", response.error);
                            $("#homePagePricingDetails").hide();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX error:", error);
                        $("#homePagePricingDetails").hide();
                    }
                });
            }

            // Handle metal type selection in modal - show/hide gold options
            function toggleModalGoldOptions() {
                const metalType = $('input[name="homePageMetalType"]:checked').val();
                if (metalType === 'gold') {
                    $('#homePageGoldOptionsSection').show();
                } else {
                    $('#homePageGoldOptionsSection').hide();
                }
            }
            
            // Handle stone type selection in modal - show/hide quality options
            function toggleModalQualityOptions() {
                const stoneType = $('input[name="homePageStoneType"]:checked').val();
                if (stoneType === 'diamond') {
                    $('#homePageQualitySection').show();
                } else {
                    $('#homePageQualitySection').hide();
                }
            }
            
            // Set initial state when modal opens
            $("#productDetailsModal").on("shown.bs.modal", function() {
                toggleModalGoldOptions();
                toggleModalQualityOptions();
            });
            
            // Initial state for modal
            $(document).on('change', 'input[name="homePageMetalType"]', function() {
                toggleModalGoldOptions();
                calculateHomePageModalPricing();
            });
            
            // Handle stone type change in modal
            $(document).on('change', 'input[name="homePageStoneType"]', function() {
                toggleModalQualityOptions();
                calculateHomePageModalPricing();
            });
            
            // Bind change events to all home page modal form fields
            $(document).on('change input',
                "#homePageRingSize, #homePageDiamondShape, #homePageCenterStoneCarat, #homePageTotalCaratWeight",
                function() {
                    calculateHomePageModalPricing(); // Update pricing breakdown
                });

            // Bind change events to radio buttons
            $(document).on('change', 'input[name="homePageGoldKarat"], input[name="homePageGoldType"], input[name="homePageStoneType"]', function() {
                calculateHomePageModalPricing(); // Update pricing breakdown
            });
        });
    </script>

    <script src="{{ env('ASSET_URL') }}/assets/js/alert.js"></script>

    <script>
        // Display product tags in product detail modal
        function displayProductTags(tags) {
            const container = $('#productTagsDisplay');
            container.empty();
            
            if (!tags || tags.length === 0) {
                return;
            }

            const tagsHtml = tags.map(tag => 
                `<span class="product-tag-badge">${tag.name}</span>`
            ).join('');

            container.html(`<div class="d-flex flex-wrap gap-2">${tagsHtml}</div>`);
        }

        // Tag Assignment Modal Functions
        let tagAssignmentSearchTimeout;
        window.tagAssignmentSelectedTags = [];
        window.pendingUploadData = null;

        function updateTagAssignmentDisplay() {
            const container = $('#tagAssignmentSelectedContainer');
            container.empty();
            
            if (window.tagAssignmentSelectedTags.length === 0) {
                container.html('<p class="text-muted small mb-0 w-100">No tags selected</p>');
                return;
            }

            window.tagAssignmentSelectedTags.forEach(tag => {
                const tagBadge = $(`
                    <span class="tag-badge-assignment" data-tag-id="${tag.id}">
                        ${tag.name}
                        <button type="button" class="tag-remove-btn" aria-label="Remove">×</button>
                    </span>
                `);
                
                tagBadge.find('button').on('click', function() {
                    window.tagAssignmentSelectedTags = window.tagAssignmentSelectedTags.filter(t => t.id !== tag.id);
                    updateTagAssignmentDisplay();
                });
                
                container.append(tagBadge);
            });
        }

        function searchTagsForAssignment(query) {
            if (tagAssignmentSearchTimeout) {
                clearTimeout(tagAssignmentSearchTimeout);
            }

            tagAssignmentSearchTimeout = setTimeout(() => {
                const url = query ? `/tags/search?q=${encodeURIComponent(query)}` : '/tags/search';
                
                fetch(url, {
                    method: 'GET',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayTagAssignmentSuggestions(data.data, query);
                    }
                })
                .catch(error => {
                    console.error('Error searching tags:', error);
                });
            }, 300);
        }

        function displayTagAssignmentSuggestions(tags, query) {
            const autocomplete = $('#tagAssignmentAutocomplete');
            autocomplete.empty();

            const trimmedQuery = query ? query.trim() : '';
            const queryLower = trimmedQuery.toLowerCase();
            
            // Check if query exactly matches any tag (case-insensitive)
            const exactMatch = tags.some(tag => tag.name.toLowerCase() === queryLower);
            
            // Show suggestions from database
            tags.forEach(tag => {
                // Skip if tag is already selected
                if (window.tagAssignmentSelectedTags.some(t => t.id === tag.id)) {
                    return;
                }

                const suggestion = $(`
                    <div class="tag-suggestion-item" data-tag-id="${tag.id}" data-tag-name="${tag.name}">
                        ${tag.name}
                        ${tag.category ? `<small class="text-muted ms-2">(${tag.category})</small>` : ''}
                    </div>
                `);
                
                suggestion.on('click', function() {
                    addTagToAssignment(tag);
                });
                
                autocomplete.append(suggestion);
            });

            // Show "Create" option if:
            // 1. Query is not empty, AND
            // 2. No exact match found (allowing users to create tags that are substrings of existing tags)
            if (trimmedQuery !== '' && !exactMatch) {
                const createOption = $(`
                    <div class="tag-suggestion-item" data-tag-name="${trimmedQuery}">
                        <i class="fa fa-plus me-2"></i>Create "${trimmedQuery}"
                    </div>
                `);
                
                createOption.on('click', function() {
                    addTagByNameToAssignment(trimmedQuery);
                });
                
                autocomplete.append(createOption);
            }

            if (autocomplete.children().length > 0) {
                autocomplete.show();
            } else {
                autocomplete.hide();
            }
        }

        function addTagToAssignment(tag) {
            // Check if tag is already selected
            if (window.tagAssignmentSelectedTags.some(t => t.id === tag.id)) {
                return;
            }

            window.tagAssignmentSelectedTags.push({
                id: tag.id,
                name: tag.name,
                slug: tag.slug
            });

            updateTagAssignmentDisplay();
            $('#tagAssignmentInput').val('');
            $('#tagAssignmentAutocomplete').hide();
        }

        function addTagByNameToAssignment(tagName) {
            // Check if tag with this name is already selected
            if (window.tagAssignmentSelectedTags.some(t => t.name.toLowerCase() === tagName.toLowerCase())) {
                return;
            }

            // Create or get tag
            fetch('/tags/create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    name: tagName
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addTagToAssignment(data.data);
                } else {
                    console.error('Error creating tag:', data.message);
                }
            })
            .catch(error => {
                console.error('Error creating tag:', error);
            });
        }

        function proceedWithUpload() {
            if (!window.pendingUploadData) {
                return;
            }

            const { itemId, jewelryName } = window.pendingUploadData;
            
            // Close tag modal
            const tagModal = bootstrap.Modal.getInstance(document.getElementById('tagAssignmentModal'));
            if (tagModal) {
                tagModal.hide();
            }

            // Close product modal
            $("#productDetailsModal").modal("hide");

            Swal.fire({
                title: 'Confirm Upload',
                text: 'Are you sure you want to upload this to the community?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, upload it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch("/upload-to-community", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({
                                item_id: itemId,
                                jewelry_name: jewelryName,
                                tag_names: window.tagAssignmentSelectedTags.map(tag => tag.name),
                            }),
                        })
                        .then((response) => response.json())
                        .then((data) => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Success!',
                                    text: data.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                });
                                // Reset tags
                                window.tagAssignmentSelectedTags = [];
                                window.pendingUploadData = null;
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch((error) => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'An error occurred. Please try again.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                }
            });
        }

        $(document).ready(function() {
            // Initialize tag assignment input
            $('#tagAssignmentInput').on('input', function() {
                const query = $(this).val();
                if (query.length > 0) {
                    searchTagsForAssignment(query);
                } else {
                    $('#tagAssignmentAutocomplete').hide();
                }
            });

            // Hide autocomplete when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#tagAssignmentInput, #tagAssignmentAutocomplete').length) {
                    $('#tagAssignmentAutocomplete').hide();
                }
            });

            // Handle Enter key in tag assignment input
            $('#tagAssignmentInput').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const query = $(this).val().trim();
                    if (query) {
                        // Check if it's a suggestion click or create new
                        const firstSuggestion = $('#tagAssignmentAutocomplete .tag-suggestion-item').first();
                        if (firstSuggestion.length) {
                            firstSuggestion.click();
                        } else {
                            addTagByNameToAssignment(query);
                        }
                    }
                }
            });

            // Reset tag assignment modal when shown and load existing tags
            $("#tagAssignmentModal").on("show.bs.modal", function() {
                $('#tagAssignmentInput').val('');
                $('#tagAssignmentAutocomplete').hide();
                
                // Load existing tags for the product
                const productId = $("#modalProductId").val();
                if (productId) {
                    fetch(`/product-data/${productId}`, {
                        method: 'GET',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.product && data.product.tags && Array.isArray(data.product.tags)) {
                            window.tagAssignmentSelectedTags = data.product.tags.map(tag => ({
                                id: tag.id,
                                name: tag.name,
                                slug: tag.slug
                            }));
                        } else {
                            window.tagAssignmentSelectedTags = [];
                        }
                        updateTagAssignmentDisplay();
                    })
                    .catch(error => {
                        console.error('Error loading product tags:', error);
                        window.tagAssignmentSelectedTags = [];
                        updateTagAssignmentDisplay();
                    });
                } else {
                    window.tagAssignmentSelectedTags = [];
                    updateTagAssignmentDisplay();
                }
            });

            // Confirm tag assignment button
            $('#confirmTagAssignmentBtn').on('click', function() {
                proceedWithUpload();
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            //upload to community - opens tag assignment modal first
            document
                .getElementById("community-button")
                .addEventListener("click", function() {

                    var itemId = document.getElementById("modalProductId")?.value?.trim() || null;
                    var jewelryName = document.getElementById("jewelryNameInput")?.value?.trim() || null;
                    console.log(itemId)
                    console.log(jewelryName)

                    if (!itemId || !jewelryName || jewelryName === 'N/A') {
                        $("#productDetailsModal").modal("hide"); // Hide modal

                        let message = !itemId ? "Item ID not found!" :
                            (jewelryName === 'N/A' ?
                                "Please assign a name to your product (not 'N/A') before posting to community." :
                                "Name field is required!");
                        Swal.fire({
                            title: 'Validation Error',
                            text: message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });

                        return;
                    }

                    // Store upload data for later use
                    window.pendingUploadData = {
                        itemId: itemId,
                        jewelryName: jewelryName
                    };

                    // Open tag assignment modal
                    const tagModal = new bootstrap.Modal(document.getElementById('tagAssignmentModal'));
                    tagModal.show();
                });
        });

        // Remove from community functionality
        document.getElementById("remove-community-button").addEventListener("click", function() {
            var itemId = document.getElementById("modalProductId")?.value?.trim() || null;

            if (!itemId) {
                Swal.fire({
                    title: 'Validation Error',
                    text: 'Item ID not found!',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            $("#productDetailsModal").modal("hide");

            Swal.fire({
                title: 'Confirm Removal',
                text: 'Are you sure you want to remove this design from the community?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, remove it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch("/remove-from-community", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                                    .content,
                            },
                            body: JSON.stringify({
                                item_id: itemId,
                            }),
                        })
                        .then((response) => response.json())
                        .then((data) => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Success!',
                                    text: data.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch((error) =>
                            Swal.fire({
                                title: 'Error!',
                                text: 'An error occurred. Please try again.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            })
                        );
                }
            });
        });
    </script>

    <script>
        $('#saveJewelryInfoBtn').on('click', function() {
            var name = $('#jewelryNameInput').val().trim();
            var details = $('#jewelryDetailsInput').val().trim();
            var productId = document.getElementById("modalProductId")?.value?.trim() || null;

            // Client-side validation
            if (!productId) {
                Swal.fire({
                    title: 'Error',
                    text: 'Product ID is missing.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            if (!name) {
                Swal.fire({
                    title: 'Error',
                    text: 'Please enter a design name.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            if (name.length > 255) {
                Swal.fire({
                    title: 'Error',
                    text: 'Name cannot exceed 255 characters.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            if (details.length > 1000) {
                Swal.fire({
                    title: 'Error',
                    text: 'Details cannot exceed 1000 characters.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            // Save name
            $.ajax({
                url: "{{ route('product.update.name') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: productId,
                    name: name
                },
                success: function(response) {
                    // Name saved successfully
                },
                error: function(xhr) {
                    console.log("Name save error:", xhr);
                }
            });

            // Save details
            $.ajax({
                url: "{{ route('product.update.details') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: productId,
                    details: details
                },
                success: function(response) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Jewelry information updated successfully!',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Failed to update details.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        });
    </script>

    <script>
            
            jQuery(document).ready(function($) {
                $('body').addClass('aipage');
                
                // Handle metal type selection - show/hide gold options
                function toggleGoldOptions() {
                    const metalType = $('input[name="metalType"]:checked').val();
                    if (metalType === 'gold') {
                        $('#goldOptionsSection').show();
                    } else {
                        $('#goldOptionsSection').hide();
                    }
                }
                
                // Handle stone type selection - show/hide quality options
                function toggleQualityOptions() {
                    const stoneType = $('input[name="stoneType"]:checked').val();
                    if (stoneType === 'diamond') {
                        $('#qualitySection').show();
                    } else {
                        $('#qualitySection').hide();
                    }
                }
                
                // Initial state
                toggleGoldOptions();
                toggleQualityOptions();
                
                // Bind change event to metal type radio buttons
                $(document).on('change', 'input[name="metalType"]', function() {
                    toggleGoldOptions();
                });
                
                // Bind change event to stone type radio buttons
                $(document).on('change', 'input[name="stoneType"]', function() {
                    toggleQualityOptions();
                });
                
              $(window).on('resize', function() {
                var windowWidth = $(window).width();

                if (windowWidth < 690) {
                  // Code for smaller screens
                    $('#generate-image').click(function(){
                        $('#ringForm1').addClass('closepanel');
                        $('.append-filter').show();
                    });
                    $('.append-filter').click(function(){
                        $('#ringForm1').removeClass('closepanel');
                        $(this).hide();
                    })
                } 
                else {
                  
                }
              }).trigger('resize'); // Trigger on load
            });

            // The jewelry calculator will handle all price calculations and form events
            // No additional setup needed here as it auto-initializes
       
    </script>

    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    </script>
@endsection
