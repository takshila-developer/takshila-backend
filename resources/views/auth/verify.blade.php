<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="{{ env('ASSET_URL') }}/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ env('ASSET_URL') }}/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>Verify Email - Takshila</title>

    <style>
        .btn-submit {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            width: 100%;
        }
    </style>
</head>

<body style="height: 100vh;">

    <!--verify email form-->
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
                    <h3 class="text-dark fw-bold mb-0 h2 text-center">Verify Your Email Address</h3>
                    <p class="text-dark text-center mt-3">Thanks for signing up! Before you can start using your
                        account, you need to verify your email address.</p>

                    @if (session('message'))
                        <div class="alert alert-success" role="alert">
                            {{ session('message') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                  <!--   <div class="mt-4 mb-4 text-center">
                        <i class="fa fa-envelope-o text-dark" style="font-size: 3rem;"></i>
                    </div>
 -->
                    <div class="p-3 rounded-3 mb-4">
                        <h5 class="text-dark fw-bold mb-2">What happens next?</h5>
                        <ul class="text-dark mb-0 px-3">
                            <li>We've sent a verification email to your registered email address</li>
                            <li>Click the verification link in the email to activate your account</li>
                            <li>If you don't see the email, check your spam folder</li>
                            <li>You can request a new verification email if needed</li>
                        </ul>
                    </div>

                    <form method="POST" action="{{ route('verification.resend') }}">
                        @csrf
                        <button type="submit"
                            class="btn btn-submit bg-white rounded-5 fw-bold px-4 pt-2 pb-2 lh-lg w-100" id="resendBtn">
                            <i class="fa fa-refresh me-2"></i>Resend Verification Email
                        </button>
                    </form>

                    <div class="w-100 mt-3 d-block text-center">
                        <a href="{{ route('logout') }}" class="text-link fw-bold text-dark"
                            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="fa fa-sign-out me-2"></i>Logout
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--verify email form-->

    <script>
        // Resend button cooldown
        const resendBtn = document.getElementById('resendBtn');
        let cooldown = 0;

        resendBtn.addEventListener('click', function() {
            if (cooldown > 0) return;

            cooldown = 60;
            this.disabled = true;

            const interval = setInterval(() => {
                cooldown--;
                if (cooldown <= 0) {
                    this.disabled = false;
                    this.innerHTML = '<i class="fa fa-refresh me-2"></i>Resend Verification Email';
                    clearInterval(interval);
                } else {
                    this.innerHTML = `<i class="fa fa-clock-o me-2"></i>Resend in ${cooldown}s`;
                }
            }, 1000);
        });
    </script>

</body>

</html>
