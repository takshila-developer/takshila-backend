<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Services\BlockchainApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrderStatusController extends Controller
{
    /**
     * Validate if a status transition is allowed
     */
    private function isValidStatusTransition($orderItem, $newStatus)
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
            $cadStage = $orderItem->stages()->where('stage', 'cad_approved')->first();
            if ($cadStage && !$cadStage->is_active) {
                // CAD stage exists but is not active - check if there's an approved submission
                $approvedCad = $orderItem->submissions()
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
        $completedStages = $orderItem->stages()
            ->where('is_active', false)
            ->pluck('stage')
            ->toArray();

        // Get current active stage
        $currentStage = $orderItem->stages()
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
                    $cadStage = $orderItem->stages()->where('stage', 'cad_approved')->first();
                    if ($cadStage) {
                        // CAD stage exists - check if approved
                        $approvedCad = $orderItem->submissions()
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
    public function updateStatus(Request $request, $orderItemId)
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
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);

            // Special handling for order_placed: if there's already an active order_placed stage, just complete it
            if ($request->status === 'order_placed') {
                $existingOrderPlaced = $orderItem->stages()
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
                        'item' => $orderItem->fresh('stages')
                    ]);
                }
            }

            // Validate status transition
            if (!$this->isValidStatusTransition($orderItem, $request->status)) {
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
                    $cadStage = $orderItem->stages()->where('stage', 'cad_approved')->first();
                    if ($cadStage) {
                        $approvedCad = $orderItem->submissions()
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

            $now = now();

            $orderItem->stages()
                ->where('is_active', true)
                ->update([
                    'completed_at' => $now,
                    'is_active' => false,
                    'status' => 'completed',
                ]);

            $isDelivered = $request->status === 'delivered';
            $orderItem->stages()->create([
                'stage' => $request->status,
                'status' => $isDelivered ? 'completed' : 'in_progress',
                'started_at' => $now,
                'completed_at' => $isDelivered ? $now : null,
                'is_active' => !$isDelivered,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully',
                'item' => $orderItem->fresh('stages')
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update order status', [
                'order_item_id' => $orderItemId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark order as ring in production (blockchain status 3)
     */
    public function markAsProcessing($orderItemId)
    {
        try {
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);

            $now = now();
            $orderItem->stages()->where('is_active', true)->update([
                'completed_at' => $now,
                'is_active'    => false,
                'status'       => 'completed',
            ]);
            $orderItem->stages()->create([
                'stage'      => 'ring_in_production',
                'status'     => 'in_progress',
                'started_at' => $now,
                'is_active'  => true,
            ]);

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 3);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (processing)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as ring in production',
                'item'    => $orderItem->fresh('stages')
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
    public function markAsShipped(Request $request, $orderItemId)
    {
        $request->validate([
            'tracking_number' => 'nullable|string|max:255',
            'tracking_details' => 'nullable|string|max:1000'
        ]);

        try {
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);

            $now = now();
            $orderItem->stages()->where('is_active', true)->update([
                'completed_at' => $now,
                'is_active' => false,
                'status' => 'completed',
            ]);
            $orderItem->stages()->create([
                'stage' => 'shipping',
                'status' => 'in_progress',
                'started_at' => $now,
                'is_active' => true,
            ]);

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
                $orderItem->update(['tracking_info' => $trackingInfo]);
            }

            // Automatically proceed to delivered after marking as shipped
            $orderItem->stages()->where('is_active', true)->update([
                'completed_at' => now(),
                'is_active' => false,
                'status' => 'completed',
            ]);
            $orderItem->stages()->create([
                'stage' => 'delivered',
                'status' => 'completed',
                'started_at' => now(),
                'completed_at' => now(),
                'is_active' => false,
            ]);

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 5);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (shipped)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as shipped and delivered',
                'item' => $orderItem->fresh('stages')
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
    public function markAsCompleted($orderItemId)
    {
        try {
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);
            $orderItem->stages()->where('is_active', true)->update([
                'completed_at' => now(),
                'is_active' => false,
                'status' => 'completed',
            ]);
            $orderItem->stages()->create([
                'stage' => 'delivered',
                'status' => 'completed',
                'started_at' => now(),
                'completed_at' => now(),
                'is_active' => false,
            ]);

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 6);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (completed)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as delivered',
                'item' => $orderItem->fresh('stages')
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
    public function markAsCancelled($orderItemId)
    {
        try {
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);
            $orderItem->order->update(['payment_status' => 'cancelled']);

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 7);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (cancelled)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as cancelled',
                'item' => $orderItem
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
    public function sendStatusEmail($orderItemId)
    {
        try {
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);
            $orderItem->order->sendStatusUpdateEmail();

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
