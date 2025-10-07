@extends('layouts.app')

@section('content')
    <title>Error Page</title>
    <style>
        .error-box {
            text-align: center;
            padding: 40px;
            background: rgb(255 255 255 / 93%);
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            max-width: 670px;
            margin: 35px auto 0px;
        }

        .error-box h1 {
            color: #e74c3c;
            font-size: 2.3rem;
            margin-bottom: 10px;
        }

        .error-box p {
            color: #555;
            margin-bottom: 28px;
            font-size: 19px;
        }

        .error-box button {
            background-color: #3498db;
            border: none;
            color: white;
            padding: 10px 20px;
            font-size: 1rem;
            border-radius: 6px;
            cursor: pointer;
        }

        .error-box button:hover {
            background-color: #2980b9;
        }
    </style>



    <div class="container pb-4">
        <div class="py-5 text-center">
            <div class="error-box">
                <h1> <strong> Payment Failed </strong></h1>
                <p>We couldn't process your payment. Please try again or contact support.</p>
                <button class="generate-btn rounded-5" onclick="window.location.href='/'">Go to Homepage</button>
            </div>
        </div>

    </div>


    <script>
        function goBack() {
            window.history.length > 1 ? window.history.back() : window.location.href = '/';
        }
    </script>
@endsection
