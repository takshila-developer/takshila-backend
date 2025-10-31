<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrderStatusController extends Controller
{
    /**
     * Update order status using the new status history system
     */
    public function updateStatus(Request $request, $orderId)
    {
        $request->validate([
            'status' => 'required|in:order_placed,cad_approved,diamond_sourced,ring_in_production,certification,shipping,delivered',
        ]);

        try {
            $order = Order::findOrFail($orderId);
            $order->updateOrderStatus($request->status);

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully',
                'order' => $order->fresh('statusHistory')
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
     * Mark order as CAD Approved
     */
    public function markAsProcessing($orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            $order->updateOrderStatus('cad_approved');

            return response()->json([
                'success' => true,
                'message' => 'Order marked as CAD Approved',
                'order' => $order->fresh('statusHistory')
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

            // Update shipping status
            $order->updateOrderStatus('shipping');

            // Update tracking number if provided
            if ($request->tracking_number) {
                $order->update(['tracking_number' => $request->tracking_number]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as shipping',
                'order' => $order->fresh('statusHistory')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark order as completed (delivered)
     */
    public function markAsCompleted($orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            $order->updateOrderStatus('delivered');

            return response()->json([
                'success' => true,
                'message' => 'Order marked as delivered',
                'order' => $order->fresh('statusHistory')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark order as cancelled (deprecated - using old payment_status system)
     */
    public function markAsCancelled($orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            $order->update(['payment_status' => 'cancelled']);

            return response()->json([
                'success' => true,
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
