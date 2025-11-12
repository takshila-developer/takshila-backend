<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="{{ env('ASSET_URL') }}/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ env('ASSET_URL') }}/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>Reset Password - Takshila</title>

    <style>
        .btn-submit {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            width: 100%;
        }
    </style>

</head>

<body style="height: 100vh;">

    <!--reset password form-->
     <div class="container-fluid">
        <div class="row">
            <div class="col-sm-5 p-0">
                <img src="{{ env('ASSET_URL') }}/assets/images/login-poster.jpg" width="100%">
                <!-- <a href="https://takshila.co" style="text-decoration: none;">
                    <img src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png" width="70"
                        class="img-fluid ms-sm-4 ms-0">
                </a> -->
            </div>


           <div class="col-sm-7 pt-sm-0 pt-4 my-auto">
                <div class="w-100 p-sm-5 rounded-4 mx-auto bg-login" style="max-width: 545px; ">
                    <h3 class="text-dark fw-bold mb-0 h2 text-center">Reset Password</h3>
                    <p class="text-dark text-center mt-1">Set a new password for your account</p>

                    <form action="{{ route('password.update') }}" method="POST" class="mt-4">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">

                        <div class="w-100 mb-3 d-block">
                            <!-- <label class="text-dark mb-1">Email Address</label> -->
                            <input type="email" name="email" value="{{ $email ?? old('email') }}"
                                placeholder="Enter your email address"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 text-dark @error('email') is-invalid @enderror"
                                required>
                            @error('email')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="w-100 mb-3 d-block">
                            <!-- <label class="text-dark mb-1">New Password</label> -->
                            <input type="password" name="password"
                                placeholder="Enter your new password (min 8 characters)"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 text-dark @error('password') is-invalid @enderror"
                                required>
                            @error('password')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="w-100 mb-4 d-block">
                            <!-- <label class="text-dark mb-1">Confirm New Password</label> -->
                            <input type="password" name="password_confirmation" placeholder="Confirm your new password"
                                class="w-100 px-3 pt-2 pb-2 log-field rounded-3 border-0 text-dark" required>
                        </div>

                        <button type="submit" class="btn btn-submit bg-white rounded-5 fw-bold px-4 pt-2 pb-2 w-100 lh-lg">
                            Reset Password
                        </button>
                        <div class="w-100 mt-3 d-block text-center">
                            <!-- Remember your password? -->
                            <p class="text-link">  <a href="{{ route('login') }}"
                                    class="fw-bold text-dark">Back to Login</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!--reset password form-->

</body>

</html>
