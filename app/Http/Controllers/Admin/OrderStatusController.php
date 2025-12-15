<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrderStatusController extends Controller
{
    /**
     * Validate if a status transition is allowed
     */
    private function isValidStatusTransition($order, $newStatus)
    {
        // Define required previous stages for each status
        $requiredStages = [
            'order_placed' => [], // Always available
            'cad_approved' => ['order_placed'],
            'diamond_sourced' => ['order_placed'], // Can start after order_placed or cad_approved
            'ring_in_production' => ['diamond_sourced'],
            'certification' => ['ring_in_production'],
            'shipping' => ['certification'],
            'delivered' => ['shipping'],
        ];

        // Special check: Cannot proceed to diamond_sourced if CAD is required but not approved
        if ($newStatus === 'diamond_sourced') {
            $cadStage = $order->orderStages()->where('stage', 'cad_approved')->first();
            if ($cadStage && !$cadStage->is_active) {
                // CAD stage exists but is not active - check if there's an approved submission
                $approvedCad = $order->submissions()
                    ->where('type', 'cad')
                    ->where('status', 'approved')
                    ->exists();

                if (!$approvedCad) {
                    // CAD was submitted but not approved by customer yet
                    return false;
                }
            }
        }

        // Get completed stages
        $completedStages = $order->orderStages()
            ->where('is_active', false)
            ->pluck('stage')
            ->toArray();

        // Get current active stage
        $currentStage = $order->orderStages()
            ->where('is_active', true)
            ->first();

        if ($currentStage) {
            $completedStages[] = $currentStage->stage;
        }

        // Check if required stages are completed
        $required = $requiredStages[$newStatus] ?? [];

        if (empty($required)) {
            return true; // No requirements
        }

        // Check if at least one required stage is completed
        foreach ($required as $reqStage) {
            if (in_array($reqStage, $completedStages)) {
                // Special check for diamond_sourced: if CAD exists, it must be approved
                if ($newStatus === 'diamond_sourced' && $reqStage === 'order_placed') {
                    $cadStage = $order->orderStages()->where('stage', 'cad_approved')->first();
                    if ($cadStage) {
                        // CAD stage exists - check if approved
                        $approvedCad = $order->submissions()
                            ->where('type', 'cad')
                            ->where('status', 'approved')
                            ->exists();

                        if (!$approvedCad) {
                            continue; // Skip this requirement, CAD not approved
                        }
                    }
                }
                return true;
            }
        }

        return false;
    }

    /**
     * Update order status using the order stages system
     */
    public function updateStatus(Request $request, $orderId)
    {
        $request->validate([
            'status' => 'required|in:order_placed,diamond_sourced,ring_in_production,certification,shipping,delivered',
        ]);

        // Prevent manually marking CAD as complete - CAD must be approved by customer
        if ($request->status === 'cad_approved') {
            return response()->json([
                'success' => false,
                'message' => 'CAD stage cannot be manually completed. It must be approved by the customer after reviewing the submitted CAD files.'
            ], 400);
        }

        try {
            $order = Order::findOrFail($orderId);

            // Special handling for order_placed: if there's already an active order_placed stage, just complete it
            if ($request->status === 'order_placed') {
                $existingOrderPlaced = $order->orderStages()
                    ->where('stage', 'order_placed')
                    ->where('is_active', true)
                    ->first();
                
                if ($existingOrderPlaced) {
                    // Just complete the existing order_placed stage
                    $existingOrderPlaced->update([
                        'is_active' => false,
                        'completed_at' => now(),
                        'status' => 'completed',
                    ]);

                    return response()->json([
                        'success' => true,
                        'message' => 'Order confirmed successfully',
                        'order' => $order->fresh('orderStages')
                    ]);
                }
            }

            // Validate status transition
            if (!$this->isValidStatusTransition($order, $request->status)) {
                $requiredStages = [
                    'diamond_sourced' => 'Order Placed',
                    'ring_in_production' => 'Diamond Sourced',
                    'certification' => 'Ring In Production',
                    'shipping' => 'Certification',
                    'delivered' => 'Shipping',
                ];

                $required = $requiredStages[$request->status] ?? 'previous stage';

                // Special message for CAD approval requirement
                if ($request->status === 'diamond_sourced') {
                    $cadStage = $order->orderStages()->where('stage', 'cad_approved')->first();
                    if ($cadStage) {
                        $approvedCad = $order->submissions()
                            ->where('type', 'cad')
                            ->where('status', 'approved')
                            ->exists();

                        if (!$approvedCad) {
                            return response()->json([
                                'success' => false,
                                'message' => "Cannot proceed. CAD must be approved by customer before moving to Diamond Sourced stage."
                            ], 400);
                        }
                    }
                }

                return response()->json([
                    'success' => false,
                    'message' => "Cannot proceed to this step. Please complete '{$required}' stage first."
                ], 400);
            }

            $order->updateOrderStatus($request->status);

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully',
                'order' => $order->fresh('orderStages')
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
     * Mark order as CAD Approved (deprecated - use submitCad instead)
     */
    public function markAsProcessing($orderId)
    {
        return response()->json([
            'success' => false,
            'message' => 'Please submit CAD files first. CAD approval is pending until customer approves.'
        ], 400);
    }

    /**
     * Mark order as shipped
     */
    public function markAsShipped(Request $request, $orderId)
    {
        $request->validate([
            'tracking_number' => 'nullable|string|max:255',
            'tracking_details' => 'nullable|string|max:1000'
        ]);

        try {
            $order = Order::findOrFail($orderId);

            // Update shipping status
            $order->updateOrderStatus('shipping');

            // Prepare tracking info
            $trackingInfo = [];
            if ($request->tracking_number) {
                $trackingInfo['tracking_number'] = $request->tracking_number;
            }
            if ($request->tracking_details) {
                $trackingInfo['tracking_details'] = $request->tracking_details;
            }

            // Update tracking_info column only
            if (!empty($trackingInfo)) {
                $order->update(['tracking_info' => $trackingInfo]);
            }

            // Automatically proceed to delivered after marking as shipped
            $order->updateOrderStatus('delivered');

            return response()->json([
                'success' => true,
                'message' => 'Order marked as shipped and delivered',
                'order' => $order->fresh('orderStages')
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
                'order' => $order->fresh('orderStages')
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
