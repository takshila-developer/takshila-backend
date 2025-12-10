<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .social-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #fff;
            border: 1px solid #ddd;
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
        .terms-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .terms-checkbox input[type="checkbox"] {
            margin-top: 0.2rem;
        }

        .terms-checkbox label {
            font-size: 0.9rem;
            line-height: 1.4;
            margin-bottom: 0;
        }

        .terms-checkbox a { text-decoration: underline; }

        .terms-checkbox a:hover {
            color: #0056b3;
        }
         .btn-submit {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            width: 100%;
        }
         .right-top-btn{
            right: 6px;
            top: 15px;
            outline: none;
            box-shadow: 0px 0px;
            transition: all 0.2s ease;
        }
        .login-nav{
            right: 54px;
            top: 18px;
        }
        .rotate-icon{  transform: rotate(180deg); }

    </style>

</head>

<body>

    <!--login form-->
     <div class="container-fluid">
        <div class="row">
            <div class="col-sm-5 p-0">
                <img src="{{ env('ASSET_URL') }}/assets/images/login-poster.jpg" width="100%">
            </div>


            <div class="col-sm-7 pt-4 my-auto">
                 <button class="right-top-btn position-absolute bg-transparent border-0 px-0"><svg xmlns="http://www.w3.org/2000/svg" height="28px" viewBox="0 -960 960 960" width="28px" fill="#6e8b79"><path d="M440-280v-400L240-480l200 200Zm80 160h80v-720h-80v720Z"/></svg></button>
               <ul class="login-nav text-center position-absolute list-unstyled pb-4" style="display: none;">
                    <li><a href="https://takshila.co/"> Home </a></li>
                    <li><a href="{{ url('/community') }}"> Community </a></li>
                    <li><a href="https://takshila.co/collections/all"> Catalogue </a></li>
                </ul>
                <div class="w-100 p-sm-0 rounded-4 mx-auto" style=" max-width: 560px; ">
                    <h3 class="text-darkgreen fw-bolder mb-0 h1 text-center"> SignUp </h3>
                    <form action="{{ route('register') }}" method="POST" class="mt-3 d-flex flex-wrap " id="registerForm">
                        @csrf
                        <input type="hidden" name="recaptcha_token" id="recaptcha_token">
                        <div class="col-sm-6 col-12 mb-3 d-block pe-sm-2">
                            <!-- <label class="text-white mb-1">Name </label> -->
                            <input type="text" name="name" value="{{ old('name') }}" placeholder="Name"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 @error('name') is-invalid @enderror">
                            @error('name')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6 col-12 mb-3 d-block pl-sm-2">
                            <!-- <label class="text-white mb-1"> Username </label> -->
                            <input type="text" name="username" value="{{ old('username') }}" placeholder="Username"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 @error('username') is-invalid @enderror">
                            @error('username')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6 col-12 mb-3 d-block pe-sm-2">
                            <!-- <label class="text-white mb-1"> Email </label> -->
                            <input type="text" name="email" value="{{ old('email') }}" placeholder="Email"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 @error('email') is-invalid @enderror">
                            @error('email')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6 col-12 mb-3 d-block pl-sm-2">
                            <!-- <label class="text-white mb-1"> Phone </label> -->
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Phone (Optional)"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 @error('phone') is-invalid @enderror">
                            @error('phone')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6 col-12 mb-3 d-block pe-sm-2">
                            <!-- <label class="text-white mb-1"> Date of Birth </label> -->
                            <input type="date" name="dob" value="{{ old('dob') }}" placeholder="Date of Birth (Optional)"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 @error('dob') is-invalid @enderror">
                            @error('dob')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6 col-12 mb-3 d-block pl-sm-2">
                            <!-- <label class="text-white mb-1"> Password </label> -->
                            <input type="password" name="password" value="" placeholder="Password"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 @error('password') is-invalid @enderror">
                            @error('password')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6 col-12 mb-3 d-block pe-sm-2">
                            <!-- <label class="text-white mb-1">Confirm Password</label> -->
                            <input type="password" name="password_confirmation" value="" placeholder="Confirm Password"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0">
                        </div>
                        <div class="col-sm-6 col-12 mb-4 d-block pl-sm-2">
                            <!-- Empty div for spacing -->
                        </div>

                        <div class="terms-checkbox">
                            <input type="checkbox" name="terms_accepted" id="terms_accepted" value="1"
                                {{ old('terms_accepted') ? 'checked' : '' }} required style="width: 15px;height: 15px;">
                            <label for="terms_accepted" class="text-dark">
                                I agree to the <a href="{{ route('terms.and.conditions') }}" class="text-darkgreen" target="_blank"> Terms and Conditions </a> and <a href="{{ route('privacy.policy') }}" class="text-darkgreen" target="_blank"> Privacy Policy </a>
                            </label>
                        </div>
                        @error('terms_accepted')
                            <div class="text-danger mb-3">{{ $message }}</div>
                        @enderror
                        @error('recaptcha')
                            <div class="text-danger mb-3">{{ $message }}</div>
                        @enderror

                             <div class="d-flex flex-wrap w-100">
                                <div class="col-sm-6 col-6 pe-2">
                                       <button type="submit" class="btn btn-submit bg-white rounded-5 fw-bold px-4 pt-2 pb-2 lh-lg">
                                Sign Up </button>
                             </div>
                                <div class="col-sm-6 col-6">
                                        <a href="{{ route('login') }}"
                                    class="btn btn-submit bg-white rounded-5 fw-bold px-4 pt-2 pb-2 lh-lg">Login</a>
                                </div>
                            </div>
                    </form>

                    <!-- <div class="w-100 mt-3 d-block text-center">
                        <p class="text-dark">Already have an account? <a href="{{ route('login') }}"
                                class="fw-bold text-dark">Login</a></p>
                    </div> -->

                    <div class="social-section">
                        <a class="social-btn" href="{{ route('google.login') }}">
                            <span class="social-logo-wrapper">
                             <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="100" height="100" viewBox="0 0 48 48">
<path fill="#FFC107" d="M43.611,20.083H42V20H24v8h11.303c-1.649,4.657-6.08,8-11.303,8c-6.627,0-12-5.373-12-12c0-6.627,5.373-12,12-12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C12.955,4,4,12.955,4,24c0,11.045,8.955,20,20,20c11.045,0,20-8.955,20-20C44,22.659,43.862,21.35,43.611,20.083z"></path><path fill="#FF3D00" d="M6.306,14.691l6.571,4.819C14.655,15.108,18.961,12,24,12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C16.318,4,9.656,8.337,6.306,14.691z"></path><path fill="#4CAF50" d="M24,44c5.166,0,9.86-1.977,13.409-5.192l-6.19-5.238C29.211,35.091,26.715,36,24,36c-5.202,0-9.619-3.317-11.283-7.946l-6.522,5.025C9.505,39.556,16.227,44,24,44z"></path><path fill="#1976D2" d="M43.611,20.083H42V20H24v8h11.303c-0.792,2.237-2.231,4.166-4.087,5.571c0.001-0.001,0.002-0.001,0.003-0.002l6.19,5.238C36.971,39.205,44,34,44,24C44,22.659,43.862,21.35,43.611,20.083z"></path>
</svg>
                            </span>
                            <span class="social-text">Sign in with Google</span>
                        </a>
                        <a class="social-btn" href="{{ route('facebook.login') }}" style="background-color: #4267b2;"">
                            <span class="social-logo-wrapper">
                            <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="100" height="100" viewBox="0 0 48 48">
<path fill="#039be5" d="M24 5A19 19 0 1 0 24 43A19 19 0 1 0 24 5Z"></path><path fill="#fff" d="M26.572,29.036h4.917l0.772-4.995h-5.69v-2.73c0-2.075,0.678-3.915,2.619-3.915h3.119v-4.359c-0.548-0.074-1.707-0.236-3.897-0.236c-4.573,0-7.254,2.415-7.254,7.917v3.323h-4.701v4.995h4.701v13.729C22.089,42.905,23.032,43,24,43c0.875,0,1.729-0.08,2.572-0.194V29.036z"></path>
</svg>
                            </span>
                            <span class="social-text text-white">Sign in with Facebook</span>
                        </a>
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
            $('#registerForm').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                
                if (typeof grecaptcha === 'undefined') {
                    alert('reCAPTCHA failed to load. Please refresh the page and try again.');
                    return;
                }
                
                grecaptcha.ready(function() {
                    grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {action: 'register'}).then(function(token) {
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
