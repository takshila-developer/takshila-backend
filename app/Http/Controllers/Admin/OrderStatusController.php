<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrderStatusController extends Controller
{
    /**
     * Update order status
     */
    public function updateStatus(Request $request, $orderId)
    {
        $request->validate([
            'status' => 'required|in:pending,processing,shipped,completed,cancelled',
            'tracking_number' => 'nullable|string|max:255'
        ]);

        try {
            $order = Order::findOrFail($orderId);
            $order->updateStatus($request->status, $request->tracking_number);

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully',
                'order' => $order
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update order status', [
                'order_id' => $orderId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark order as processing
     */
    public function markAsProcessing($orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            $order->markAsProcessing();

            return response()->json([
                'success' => true,
                'message' => 'Order marked as processing',
                'order' => $order
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark order as shipped
     */
    public function markAsShipped(Request $request, $orderId)
    {
        $request->validate([
            'tracking_number' => 'nullable|string|max:255'
        ]);

        try {
            $order = Order::findOrFail($orderId);
            $order->markAsShipped($request->tracking_number);

            return response()->json([
                'success' => true,
                'message' => 'Order marked as shipped',
                'order' => $order
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark order as completed
     */
    public function markAsCompleted($orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            $order->markAsCompleted();

            return response()->json([
                'success' => true,
                'message' => 'Order marked as completed',
                'order' => $order
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark order as cancelled
     */
    public function markAsCancelled($orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            $order->markAsCancelled();

            return response()->json([
                'success' => true,z
                'message' => 'Order marked as cancelled',
                'order' => $order
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send status update email manually
     */
    public function sendStatusEmail($orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            $order->sendStatusUpdateEmail();

            return response()->json([
                'success' => true,
                'message' => 'Status update email sent successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send email: ' . $e->getMessage()
            ], 500);
        }
    }
}
