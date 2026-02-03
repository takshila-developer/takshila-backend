<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Takshila - AI Jewelry Design')</title>
    @yield('meta')
    <link rel="icon" type="image/x-icon" href="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png">
    <link href="{{ env('ASSET_URL') }}/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ env('ASSET_URL') }}/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.1-rc.1/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/LikaloLLC/tourguide.js@0.2.0/tourguide.css">
    <!-- Include Toastr CSS and JS -->
    <link href="//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet" />
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.css">

    <style>
        /* Style for input and select fields */
        input,
        select {
            background-color: rgba(124, 124, 124, 0.3) !important;
            border-color: #252525 !important;
            padding: 16px 20px !important;
            color: #fff !important;
            outline: none !important;
            font-size: 14px !important;
            box-shadow: none !important;
            font-weight: 400 !important;
            border-radius: 0 !important;
            appearance: none;
            place
            /* Remove default browser styles */
        }

        /* Dropdown options styling */
        select option {
            background-color: #36595c !important;
            /* Dropdown background color */
            color: #fff !important;
            /* Dropdown text color */
        }

        /* Style for dropdown on focus */
        select:focus {
            background-color: rgba(124, 124, 124, 0.5) !important;
            border-color: #ffffff !important;
            /* Highlight border */
        }

        /* Hover effect for dropdown options */
        select option:hover {
            background-color: rgba(255, 255, 255, 0.1) !important;
            /* Slightly lighter background on hover */
            color: #ffffff !important;
            /* Ensure text remains visible */
        }
    </style>



    <!-- Custom Alert Styles -->
    <style>
        /* General Styles */
        .custom-alert {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        /* Alert Content */
        .custom-alert-content {
            background: rgb(0 0 0 / 48%);
            padding: 40px 30px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 450px;
            animation: fadeIn 0.3s ease-in-out;
            border: 1px solid rgb(255 255 255 / 51%);
        }

        /* Message Text */
        .custom-alert-content p {
            font-size: 16px;
            margin-bottom: 36px;
            color: #ffffff;
            text-align: left;
            text-transform: capitalize;
            line-height: 1.7;
        }

        /* Buttons */
        .custom-alert-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .custom-alert-buttons button {
            padding: 8px 16px;
            font-size: 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.2s;
        }

        #action-alert-yes {
            background: #007bff;
            color: white;
        }

        #action-alert-no {
            background: #dc3545;
            color: white;
        }

        .message-alert-buttons button {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(61 98 98) 80%);
            border-radius: 30px 30px;
            border: 1px solid #224043;
            padding: 9px 49px;
            font-weight: 600;
            color: #fff;
        }

        .custom-alert-buttons button:hover {
            opacity: 0.8;
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                transform: scale(0.9);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Mobile Responsiveness */
        @media (max-width: 480px) {
            .custom-alert-content {
                width: 95%;
                padding: 15px;
            }

            .custom-alert-buttons {
                flex-direction: column;
                gap: 5px;
            }

            .custom-alert-buttons button {
                width: 100%;
            }
        }
    </style>


</head>
<script async src="https://www.googletagmanager.com/gtag/js?id=G-X1767HQFGR"></script>
<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());

    gtag('config', 'G-X1767HQFGR');
</script>

<body>

    <!-- Custom Action Alert Modal -->
    <div id="action-alert" class="custom-alert">
        <div class="custom-alert-content">
            <p id="action-alert-content"></p>
            <div class="custom-alert-buttons">
                <button id="action-alert-yes">Yes</button>
                <button id="action-alert-no">No</button>
            </div>
        </div>
    </div>

    <!-- Custom Message Alert Modal -->
    <div id="message-alert" class="custom-alert">
        <div class="custom-alert-content">
            <p id="message-alert-content"></p>
            <div class="message-alert-buttons">
                <button id="message-alert-close">Close</button>
            </div>
        </div>
    </div>

    <header class="pt-0 pb-0">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-10 col-6 ps-sm-0">
                    <nav class="navbar navbar-expand-sm p-sm-0">
                        <a class="navbar-brand text-white fw-bold font-larger col-sm-2 text-center"
                            href="https://takshila.co"><img src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png"
                                width="70" class="img-fluid ms-sm-4 ms-0"></a>
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapsibleNavbar">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        <div class="collapse navbar-collapse justify-content-center" id="collapsibleNavbar">
                            <ul class="navbar-nav text-white">
                                <li class="nav-item">
                                    <a class="nav-link" href="https://takshila.co/"> Home </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ url('/community') }}"> Community </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="https://takshila.co/collections/all">
                                        Catalogue </a>
                                </li>


                                <li class="nav-item">
                                    <a class="nav-link" href="{{ url('/my-activity') }}"> My Activity </a>
                                </li>
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" role="button"
                                        data-bs-toggle="dropdown"> About Us </a>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="https://takshila.co/pages/our-story"> Our
                                                Story </a></li>
                                        <li><a class="dropdown-item"
                                                href="https://takshila.co/blogs/news/embark-on-an-effortless-journey-to-your-personalized-masterpiece">
                                                Blog </a></li>
                                        <li><a class="dropdown-item" href="https://takshila.co/pages/faqs"> FAQ's </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nav-item me-2"><a class="nav-link text-white post-btn"
                                        href="{{ url('/') }}"> AI Designer </a>
                                </li>
                                <li class="nav-item"><a class="nav-link text-white post-btn" data-bs-toggle="modal"
                                        data-bs-target="#postDesignModal">+ Your Design </a></li>
                            </ul>
                        </div>
                    </nav>

                </div>


                <div class="col-sm-2 col-6 mt-auto mb-auto top-text pe-sm-3">
                    <!--<ul class="d-flex text-white text-decoration-none list-unstyled p-0 m-0 gap-3">-->
                    <!--    <li><a href="#" class="h5 text-dark"> <i class="fa fa-search"></i></a></li>-->
                    <!--    <li><a href="#" class="h5 text-dark"> <i class="fa fa-user-o"></i></a></li>-->
                    <!--    <li><a href="#" class="h5 text-dark"> <i class="fa fa-heart-o"></i></a></li>-->
                    <!--    <li><a href="#" class="h5 text-dark"> <i class="fa fa-cart"></i></a></li>-->
                    <!--    <li>-->
                    <!--        <form action="{{ route('logout') }}" method="POST" class="d-inline">-->
                    <!--            @csrf-->
                    <!--            <button type="submit" class="btn btn-link h5 text-dark p-0 m-0"-->
                    <!--                style="text-decoration: none;">-->
                    <!--                <i class="fa fa-sign-out"></i>-->
                    <!--            </button>-->
                    <!--        </form>-->
                    <!--    </li>-->
                    <!--</ul>-->
                    <div class="d-flex justify-content-end">
                        <div class="me-3 my-auto">
                            <button class="instruc-btn" id="communitybutton" data-bs-toggle="modal" data-bs-target="#stepcommunity"> ! </button>
                            <button class="instruc-btn" id="tourbutton"> ! </button>
                        </div>
                        <div class="dropdown">
                            <button type="button" class="btn btn-primary dropdown-toggle m-0"
                                data-bs-toggle="dropdown">
                                <i class="fa fa-user-circle"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ url('/my-activity') }}">My Activity</a></li>
                                <li><a class="dropdown-item" href="{{ url('/orders') }}">My Orders</a></li>
                                <li><a class="dropdown-item" href="{{ route('terms.and.conditions') }}">Terms &
                                        Conditions</a></li>
                                <li><a class="dropdown-item" href="{{ route('profile.settings') }}">Profile Settings</a></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-link h5 text-white m-0"
                                            style="text-decoration: none;">
                                            Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                        <span class="text-white svg-upg my-auto">
                            <div class="box-switch ms-sm-3 ms-2">
                                <div class="switch"></div>
                            </div>
                    </div>
                </div>

            </div>
        </div>


    </header>

    @yield('content')

    <section class="pt-5 pb-3">
        <div class="container">
            <div class="row text-center">
                <h6 class="text-dark mb-0 copyright-text"> Copyright &copy; 2024. All Right Reserved </h6>
            </div>
        </div>
    </section>


    {{-- <div class="modal fade" id="myModal" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
          <div class="modal-dialog h-100 d-flex m-auto">
            <div class="modal-content p-0 m-auto">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
  
              <div class="modal-body p-0">
                    <img src="{{ env('ASSET_URL') }}/assets/images/cristmis-banner.jpg" class="w-100 d-sm-block d-none">

                    <img src="{{ env('ASSET_URL') }}/assets/images/mob-cristmis.jpg" class="w-100 d-block d-sm-none">
              </div>
          
            </div>
          </div>
      </div> --}}


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

    <script>
        // Safe tourguide initialization - define before loading the library
        window.TourguideSafeFallback = function() {
            return {
                start: function() {
                    console.log('Tourguide safe fallback: Not configured for this page');
                }
            };
        };
    </script>

    {{-- <script>
          document.addEventListener('DOMContentLoaded', (event) => {
            var myModal = new bootstrap.Modal(document.getElementById('myModal'));
            myModal.show();
          });
    </script> --}}

    <!-- Meta Pixel Code -->
    <script>
        ! function(f, b, e, v, n, t, s) {
            if (f.fbq) return;
            n = f.fbq = function() {
                n.callMethod ?
                    n.callMethod.apply(n, arguments) : n.queue.push(arguments)
            };
            if (!f._fbq) f._fbq = n;
            n.push = n;
            n.loaded = !0;
            n.version = '2.0';
            n.queue = [];
            t = b.createElement(e);
            t.async = !0;
            t.src = v;
            s = b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t, s)
        }(window, document, 'script',
            'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '845018354852061');
        fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
            src="https://www.facebook.com/tr?id=845018354852061&ev=PageView&noscript=1" /></noscript>
    <!-- End Meta Pixel Code -->


    <script src="https://cdn.jsdelivr.net/gh/LikaloLLC/tourguide.js@0.2.0/tourguide.min.js"></script>
    <script src="{{ env('ASSET_URL') }}/assets/js/bootstrap.bundle.min.js"></script>
    <script src="{{ env('ASSET_URL') }}/assets/js/alert.js"></script>
    <!--<script src="https://code.jquery.com/jquery-3.3.1.slim.min.js"></script>-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.1-rc.1/js/select2.min.js"></script>
    <script src="//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- SweetAlert2 Custom Styling -->
    <style>
        .swal2-confirm {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(61 98 98) 80%);
            color: #fff;
            border-radius: 30px 30px;
            margin-top: 15px;
            width: 93%;
            font-size: 15px;
            font-weight: 500;
            padding: 13px;
        }

        .swal2-confirm:hover {
            background-color: #5c636a !important;
            border-color: #565e64 !important;
            color: #fff !important;
        }

        .swal2-confirm:focus {
            color: #fff !important;
            background-color: #5c636a !important;
            border-color: #565e64 !important;
            box-shadow: 0 0 0 0.25rem rgba(130, 138, 145, 0.5) !important;
        }

        .swal2-cancel {
            background-color: #6c757d !important;
            border-color: #6c757d !important;
            color: #fff !important;
            font-size: 1rem !important;
            font-weight: 400 !important;
            line-height: 1.5 !important;
            text-align: center !important;
            text-decoration: none !important;
            vertical-align: middle !important;
            cursor: pointer !important;
            border: 1px solid transparent !important;
            padding: 0.375rem 0.75rem !important;
            border-radius: 0.25rem !important;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out !important;
        }

        .swal2-cancel:hover {
            background-color: #5c636a !important;
            border-color: #565e64 !important;
            color: #fff !important;
        }

        .swal2-cancel:focus {
            color: #fff !important;
            background-color: #5c636a !important;
            border-color: #565e64 !important;
            box-shadow: 0 0 0 0.25rem rgba(130, 138, 145, 0.5) !important;
        }
    </style>

    @yield('script')


    <script>
        $(document).ready(function() {
            $("#postDesignForm").submit(function(e) {

                e.preventDefault();

                // Validate carat weights before form submission
                // Check if we're in modal or regular form
                const centerStoneId = document.getElementById("centerStoneCaratModal") ?
                    "centerStoneCaratModal" : "centerStoneCarat";
                const totalCaratId = document.getElementById("totalCaratWeightModal") ?
                    "totalCaratWeightModal" : "totalCaratWeight";

                const validation = window.jewelryCalculator.validateCaratWeightsForSubmission(
                    centerStoneId,
                    totalCaratId
                );

                if (!validation.valid) {
                    Swal.fire({
                        title: 'Validation Error',
                        text: validation.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                let formData = new FormData(this);

                // Store only description in meta_data
                let metaData = {
                    goldType: document.querySelector('input[name="goldType"]:checked')
                        ?.value || null,
                    goldKarat: document.querySelector('input[name="goldKarat"]:checked')
                        ?.value || null,
                    ringSize: parseFloat(document.getElementById("ringSize")?.value) || 0,
                    diamondShape: document.getElementById("diamondShapeModal")?.value || document
                        .getElementById("diamondShape")?.value || null,
                    quality: document.getElementById("qualityValueModal")?.value || document
                        .getElementById("qualityHidden")?.value || null,
                    centerStoneCarat: parseFloat(
                        document.getElementById("centerStoneCarat")?.value
                    ) || 0,
                    totalCaratWeight: parseFloat(
                        document.getElementById("totalCaratWeight")?.value
                    ) || 0,
                    description: $("#designDescription").val()
                };
                formData.append("meta_data", JSON.stringify(metaData));

                $.ajax({
                    url: "/post-design",
                    method: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.fire({
                            title: 'Success!',
                            text: 'Design posted successfully!',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(error) {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Error posting design. Please try again.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });
        });
    </script>



    <script>
        // $(document).ready(function() {
        //     $('body').addClass('aipage');
        // });
        $(".box-switch").on("click", () => {
            $("body").toggleClass("light");
        });
    </script>




    <script>
        function formatState(state) {
            if (!state.id) {
                return state.text;
            }
            var $state = $(
                '<span><img src="' + $(state.element).attr('data-src') + '" class="img-flag" /> ' + state.text +
                '</span>'
            );
            return $state;
        };
        $('.icon-imgs').select2({
            minimumResultsForSearch: Infinity,
            templateResult: formatState,
            templateSelection: formatState
        });
    </script>



    <script>
        // Initialize Tourguide instance with error handling
        var tourguide = null;

        try {
            if (typeof Tourguide !== 'undefined') {
                // Only initialize if we're on a page that needs tourguide
                var currentPath = window.location.pathname;
                var tourguidePages = ['/', '/welcome', '/home'];

                if (tourguidePages.includes(currentPath)) {
                    tourguide = new Tourguide({
                        autoplay: false,
                        smooth: true,
                        keyboardControls: true,
                        exitOnEscape: true,
                        exitOnOverlayClick: true,
                        showCloseButton: true,
                        showProgress: true,
                        showStepNumbers: true
                    });
                } else {
                    // Create a dummy tourguide object to prevent errors
                    tourguide = {
                        start: function() {
                            console.log('Tourguide not available on this page:', currentPath);
                        }
                    };
                }
            }
        } catch (error) {
            console.log('Tourguide initialization failed:', error);
            // Create a safe fallback
            tourguide = {
                start: function() {
                    console.log('Tourguide disabled due to initialization error');
                }
            };
        }

        // Function to start the tour
        function startTour() {
            try {
                if (tourguide && typeof tourguide.start === 'function') {
                    tourguide.start();
                } else {
                    console.log('Tour guide not available or disabled');
                }
            } catch (error) {
                console.log('Tour guide start failed:', error);
            }
        }

        // Event: Attach the tour start to the button click with error handling
        window.addEventListener('DOMContentLoaded', function() {
            try {
                var tourbutton = document.getElementById("tourbutton");
                if (tourbutton) {
                    tourbutton.addEventListener("click", function(e) {
                        e.preventDefault();
                        startTour();
                    });
                }
            } catch (error) {
                console.log('Tour button event setup failed:', error);
            }

            // Optional: Auto-start the tour on page load
            // startTour();
        });

        // Global error handler for tourguide
        window.addEventListener('error', function(e) {
            if (e.message && e.message.includes('tourguide')) {
                console.log('Tourguide error caught:', e.message);
                e.preventDefault();
                return false;
            }
        });
        // Optional: Use custom event to start tour with error handling
        document.addEventListener("startTourEvent", function() {
            try {
                startTour();
            } catch (error) {
                console.log('Custom tour start event failed:', error);
            }
        });

        // window.onload = function () {
        //   startTour();
        // };
        window.onload = function() {
            try {
                var currentPath = window.location.pathname;
                var tourguidePages = ['/', '/welcome', '/home'];

                if (!sessionStorage.getItem("tourStarted") &&
                    tourguidePages.includes(currentPath) &&
                    tourguide &&
                    tourguide.start &&
                    typeof tourguide.start === 'function') {
                    startTour();
                    sessionStorage.setItem("tourStarted", "true");
                }
            } catch (error) {
                console.log('Auto-start tour failed:', error);
            }
        };
    </script>


    <script>
        $(document).ready(function() {
            $(document).ready(function() {
                $('.show-sidebar').click(function() {
                    $('.tools-box-side').css('left', '0');
                    $('.tools-top').addClass('bg-blur');
                });
                $('.close-sidebar').click(function() {
                    $('.tools-box-side').css('left', '-100%');
                    $('.tools-top').removeClass('bg-blur');
                });

            });
        });
    </script>
    <!-- Google tag (gtag.js) -->

    @auth
        <!-- Include Post Design Modal for authenticated users -->
        @include('components.post-design-modal')

        <!-- Include Jewelry Calculator for authenticated users -->
        <script src="{{ env('ASSET_URL') }}/assets/js/jewelry-calculator.js"></script>

        <!-- Include Onboarding Modal for non-onboarded users -->
        @if(!Auth::user()->is_onboarded)
            @include('components.onboarding-modal')
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Show onboarding modal automatically if user is not onboarded
                    if (typeof showOnboardingModal === 'function') {
                        showOnboardingModal();
                    } else {
                        // Wait a bit for the script to load
                        setTimeout(function() {
                            if (typeof showOnboardingModal === 'function') {
                                showOnboardingModal();
                            }
                        }, 500);
                    }
                });
            </script>
        @endif
    @endauth


     <script>
        document.addEventListener("DOMContentLoaded", function() {
          // Get current URL path
          const path = window.location.pathname;

          // Select both menus
          const menuHome = document.getElementById("tourbutton");
          const menuCommunity = document.getElementById("communitybutton");

          // Hide both first (for safety)
          if (menuHome) menuHome.style.display = "none";
          if (menuCommunity) menuCommunity.style.display = "none";

          // Check which page we're on
          if (path === "/" || path === "/") {
            // Show Home menu
            if (menuHome) menuHome.style.display = "block";
          } else if (path.includes("/community")) {
            // Show Community menu
            if (menuCommunity) menuCommunity.style.display = "block";
          }
        });
        </script>
        

        <script type="text/javascript">
            $('[data-fancybox="gallery"]').fancybox({
              buttons: [
                "slideShow",
                "thumbs",
                "zoom",
                "fullScreen",
                "share",
                "close"
              ],
              loop: false,
              protect: true
            });

        </script>

</body>

</html>
