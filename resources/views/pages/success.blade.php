@extends('layouts.app')

@section('content')
    <title> Success Page</title>
    <style>
        .success-box {
            background: rgb(255 255 255 / 51%);
            padding: 40px;
            text-align: center;
            border-radius: 10px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 625px;
            margin: auto;
        }

        .success-box h1 {
            color: #2ecc71;
            font-size: 3rem;
            font-weight: 700;
        }

        .success-box p {
            color: #555;
            font-size: 18px;
            margin: 10px 0 20px;
        }

        .success-box button {
            background: #2ecc71;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .success-box button:hover {
            background: #27ae60;
        }
    </style>



    <div class="container pb-4 pt-5 mt-5">
        <div class="py-5 text-center">
            <div class="success-box">
                <h1>Order Successful!</h1>
                <p>Your order has been placed successfully.</p>
                @if (isset($orderNumber))
                    <p><strong>Order Number:</strong> {{ $orderNumber }}</p>
                @endif
                <button onclick="window.location.href='/'">Go to Homepage</button>
            </div>
        </div>

    </div>
@endsection
