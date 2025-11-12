<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="{{ env('ASSET_URL') }}/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ env('ASSET_URL') }}/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>Email Verified - Takshila</title>

    <style>
        .btn-submit {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            width: 100%;
        }
    </style>
</head>

<body style="height: 100vh;">

    <!--verification success form-->
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-5 p-0">
                <img src="{{ env('ASSET_URL') }}/assets/images/login-poster.jpg" width="100%">
                <!-- <a href="https://takshila.co" style="text-decoration: none;">
                    <img src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png" width="70"
                        class="img-fluid ms-sm-4 ms-0">
                </a> -->
            </div>

            <div class="col-sm-7 pt-sm-0 my-auto">
                <div class="w-100 p-sm-5 rounded-4 mx-auto bg-login" style="max-width: 545px; ">
                     <i class="fa fa-check-circle text-success"
                            style="font-size: 4rem; animation: bounce 2s infinite;"></i>
                    <h3 class="text-dark fw-bold mb-0 h2 mt-1 text-center">Email Verified Successfully!</h3>
                    <p class="text-dark text-center mt-2">Your email address has been verified. You can now access all
                        features of your Takshila account.</p>

                    <div class="p-3 rounded-3 mb-4 text-center">
                        <h5 class="text-dark fw-bold mb-2">Redirecting to Home Page</h5>
                        <p class="text-dark mb-2">You will be automatically redirected to the home page in:</p>
                        <div class="text-success fw-bold" style="font-size: 2rem;" id="countdown">5</div>
                    </div>

                    <a href="{{ route('home') }}"
                        class="btn btn-submit bg-white rounded-5 fw-bold px-4 pt-2 pb-2 lh-lg w-100 text-decoration-none">
                        <i class="fa fa-home me-2"></i>Go to Home Page
                    </a>
                </div>
            </div>
        </div>
    </div>
    <!--verification success form-->

    <style>
        @keyframes bounce {

            0%,
            20%,
            50%,
            80%,
            100% {
                transform: translateY(0);
            }

            40% {
                transform: translateY(-10px);
            }

            60% {
                transform: translateY(-5px);
            }
        }
    </style>

    <script>
        // Countdown timer
        let countdown = 5;
        const countdownElement = document.getElementById('countdown');

        const timer = setInterval(() => {
            countdown--;
            countdownElement.textContent = countdown;

            if (countdown <= 0) {
                clearInterval(timer);
                window.location.href = '{{ route('home') }}';
            }
        }, 1000);
    </script>

</body>

</html>
