<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
     <title> Login – Takshila Jewelry Design Platform </title>
     <meta name="description" content="Log in to your Takshila account to design jewelry (rings, pendants, necklaces & more) and join the community marketplace, or sign up now to start creating with AI and launch your own jewelry line.">
     <meta name="keywords" content="Takshila login, jewelry platform account, create Takshila account, AI jewelry design signup, design rings online, design necklaces online, design earrings online, design bracelets online">
    <link href="{{ env('ASSET_URL') }}/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ env('ASSET_URL') }}/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>

    <style>
        body{  background-color: #e9e9e9; }
        .social-section {
            display: flex;
            justify-content: center;
            gap: 0.6rem;
            margin-top: 1.5rem;
        }

        .social-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #fff;
            border: 0px solid #ddd;
            border-radius: 5px;
           padding: 0.7rem 0.8rem;
          cursor: pointer;
          transition: all 0.3s ease;
          box-shadow: 0px 2px 5px rgba(0, 0, 0, 0.1);
          font-size: 1rem;
          text-decoration: none;
          width: 100%;
          max-width: 41%;
          justify-content: center;
        }

        .social-btn:hover {
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.2);
        }

        .social-logo-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 24px;
            width: 24px;
        }

        .social-logo {
            height: 100%;
            width: auto;
        }

        .social-text {
            font-size: 14px;
            font-weight: 600;
            color: #333;
        }

        .page-loader {
            width: 100%;
            height: 100vh;
            position: absolute;
            background: #272727;
            z-index: 1000;
        }

        .page-loader .txt {
            color: #666;
            text-align: center;
            top: 40%;
            position: relative;
            text-transform: uppercase;
            letter-spacing: 0.3rem;
            font-weight: bold;
            line-height: 1.5;
        }   
        .btn-submit {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            width: 100%;
        }
        .right-top-btn{
            right: 15px;
            top: 15px;
            outline: none;
            box-shadow: 0px 0px;
            transition: all 0.2s ease;
        }
        .login-nav{
            right: 54px;
            top: 18px;
        }

        /* SPINNER ANIMATION */
        .spinner {
            position: relative;
            top: 35%;
            width: 80px;
            height: 80px;
            margin: 0 auto;
            background-color: #fff;
            border-radius: 100%;
            -webkit-animation: sk-scaleout 1s infinite ease-in-out;
            animation: sk-scaleout 1s infinite ease-in-out;
        }
        .rotate-icon{
            transform: rotate(180deg);
        }

        @-webkit-keyframes sk-scaleout {
            0% {
                -webkit-transform: scale(0);
            }

            100% {
                -webkit-transform: scale(1);
                opacity: 0;
            }
        }

        @keyframes sk-scaleout {
            0% {
                -webkit-transform: scale(0);
                transform: scale(0);
            }

            100% {
                -webkit-transform: scale(1);
                transform: scale(1);
                opacity: 0;
            }
        }
    </style>

</head>

<body style="height: 100vh;">

    <!--<div class="page-loader">-->
    <!--	<div class="spinner"></div>-->
    <!--	<div class="txt">Cargando<br>vacaciones</div>-->
    <!--</div>-->

    <!--login form-->
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-5 p-0">
                <img src="{{ env('ASSET_URL') }}/assets/images/login-poster.jpg" width="100%">
                <!-- <a href="https://takshila.co" style="text-decoration: none;">
                    <img src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png" width="70"
                        class="img-fluid ms-sm-4 ms-0">
                </a> -->
            </div>
            <!--<div class="col-sm-7 mt-auto mb-auto">-->
            <!--    <h3 class="text-white fw-bold mb-0 h1"> Welcome To My Store </h3>-->
            <!--</div>-->
            <div class="col-sm-7 pt-4 my-auto">
                <button class="right-top-btn position-absolute bg-transparent border-0"><svg xmlns="http://www.w3.org/2000/svg" height="28px" viewBox="0 -960 960 960" width="28px" fill="#6e8b79"><path d="M440-280v-400L240-480l200 200Zm80 160h80v-720h-80v720Z"/></svg></button>
                <ul class="login-nav text-center position-absolute list-unstyled pb-4" style="display: none;">
                    <li><a href="https://takshila.co/"> Home </a></li>
                    <li><a href="{{ url('/community') }}"> Community </a></li>
                    <li><a href="https://takshila.co/collections/all"> Catalogue </a></li>
                </ul>
                <div class="w-100 p-sm-0 rounded-4 mx-auto bg-login" style="max-width: 560px;">
                    <h3 class="text-darkgreen fw-bolder mb-0 h2 text-center"> Please Login To Continue </h3>
                    <form action="{{ route('login') }}" method="POST" class="mt-3" id="loginForm">
                        @csrf
                        @if (isset($redirect))
                            <input type="hidden" name="redirect" value="{{ $redirect }}">
                        @endif
                        <input type="hidden" name="recaptcha_token" id="recaptcha_token">
                        <div class="w-100 mb-3 d-block">
                            <input type="text" name="email" value="" placeholder="Enter Your Email"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 text-dark" />
                        </div>
                        <div class="w-100 mb-4 d-block">
                            <input type="password" name="password" value="" placeholder="Enter Your Password"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 text-dark" />
                        </div>
                        <div class="w-100 mb-3 d-block text-end">
                            <a href="{{ route('password.request') }}"
                                class="text-dark fw-bold text-decoration-none">Forgot Password?</a>
                        </div>
                        @error('recaptcha')
                            <div class="w-100 mb-3 d-block">
                                <div class="text-danger">{{ $message }}</div>
                            </div>
                        @enderror

                        <div class="d-flex flex-wrap">
                            <div class="col-sm-6 col-6 pe-2">
                                <button type="submit" class="btn btn-submit rounded-5 fw-bold px-4 pt-2 pb-2 lh-lg d-inline-block">
                            Login </button>
                             </div>

                             <div class="col-sm-6 col-6">
                                     <a href="{{ url('/register') }}"
                                    class="btn btn-submit rounded-5 col-sm-5 fw-bold px-4 pt-2 pb-2 lh-lg d-inline-block"> Sign Up </a>
                                </div>
                        </div>

                        <!-- <div class="w-100 mt-3 d-block text-center">
                            <p class="text-link"> Don't have an account? <a href="{{ url('/register') }}"
                                    class="fw-bold text-dark"> Sign Up </a></p>  
                        </div> -->

                        <div class="social-section flex-wrap">
                            <a class="social-btn"
                                href="{{ route('google.login') }}{{ isset($redirect) ? '?redirect=' . urlencode($redirect) : '' }}">
                                <span class="social-logo-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="100"
                                        height="100" viewBox="0 0 48 48">
                                        <path fill="#FFC107"
                                            d="M43.611,20.083H42V20H24v8h11.303c-1.649,4.657-6.08,8-11.303,8c-6.627,0-12-5.373-12-12c0-6.627,5.373-12,12-12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C12.955,4,4,12.955,4,24c0,11.045,8.955,20,20,20c11.045,0,20-8.955,20-20C44,22.659,43.862,21.35,43.611,20.083z">
                                        </path>
                                        <path fill="#FF3D00"
                                            d="M6.306,14.691l6.571,4.819C14.655,15.108,18.961,12,24,12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C16.318,4,9.656,8.337,6.306,14.691z">
                                        </path>
                                        <path fill="#4CAF50"
                                            d="M24,44c5.166,0,9.86-1.977,13.409-5.192l-6.19-5.238C29.211,35.091,26.715,36,24,36c-5.202,0-9.619-3.317-11.283-7.946l-6.522,5.025C9.505,39.556,16.227,44,24,44z">
                                        </path>
                                        <path fill="#1976D2"
                                            d="M43.611,20.083H42V20H24v8h11.303c-0.792,2.237-2.231,4.166-4.087,5.571c0.001-0.001,0.002-0.001,0.003-0.002l6.19,5.238C36.971,39.205,44,34,44,24C44,22.659,43.862,21.35,43.611,20.083z">
                                        </path>
                                    </svg>
                                </span>
                                <span class="social-text">Sign in with Google</span>
                            </a>
                            <a class="social-btn"
                                href="{{ route('facebook.login') }}{{ isset($redirect) ? '?redirect=' . urlencode($redirect) : '' }}" style="background-color: #4267b2;">
                                <span class="social-logo-wrapper">
                                    <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="100"
                                        height="100" viewBox="0 0 48 48">
                                        <path fill="#fff" d="M24 5A19 19 0 1 0 24 43A19 19 0 1 0 24 5Z"></path>
                                        <path fill="#4267b2"
                                            d="M26.572,29.036h4.917l0.772-4.995h-5.69v-2.73c0-2.075,0.678-3.915,2.619-3.915h3.119v-4.359c-0.548-0.074-1.707-0.236-3.897-0.236c-4.573,0-7.254,2.415-7.254,7.917v3.323h-4.701v4.995h4.701v13.729C22.089,42.905,23.032,43,24,43c0.875,0,1.729-0.08,2.572-0.194V29.036z">
                                        </path>
                                    </svg>
                                </span>
                                <span class="social-text text-white">Sign in with Facebook </span>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>
    <!--login form-->



    <script>
        $(document).ready(function(){
            $('.right-top-btn').click(function(){
                $('.login-nav').fadeToggle("slow");
                $(this).toggleClass('rotate-icon');
            });

            // reCAPTCHA v3 handling
            $('#loginForm').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                
                if (typeof grecaptcha === 'undefined') {
                    alert('reCAPTCHA failed to load. Please refresh the page and try again.');
                    return;
                }
                
                grecaptcha.ready(function() {
                    grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {action: 'login'}).then(function(token) {
                        document.getElementById('recaptcha_token').value = token;
                        form.submit();
                    }).catch(function(error) {
                        console.error('reCAPTCHA error:', error);
                        alert('reCAPTCHA verification failed. Please try again.');
                    });
                });
            });
        });
    </script>

</body>

</html>
