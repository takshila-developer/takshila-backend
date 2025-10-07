<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{


    public function store(Request $request)
    {
        $request->validate([
            'billing_address' => 'required|json',
            'shipping_address' => 'required|json',
            'order_info' => 'required|json',
        ]);

        $order = Order::create([
            'user_id' => Auth::id(),
            'billing_address' => $request->billing_address,
            'shipping_address' => $request->shipping_address,
            'order_info' => $request->order_info,
        ]);

        return response()->json(['success' => true, 'message' => 'Order stored successfully!', 'order' => $order]);
    }


}
