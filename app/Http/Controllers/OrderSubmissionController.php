<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderSubmissionController extends Controller
{
    /**
     * Approve a CAD submission
     */
    public function approve(Request $request, $orderId, $submissionId)
    {
        try {
            $order = Order::findOrFail($orderId);

            // Ensure the order belongs to the authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $submission = OrderSubmission::where('id', $submissionId)
                ->where('order_id', $orderId)
                ->where('type', 'cad')
                ->whereIn('status', ['pending', 'under_review'])
                ->firstOrFail();

            // Update submission status
            $submission->update([
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            // Activate the CAD approved stage
            $cadStage = $order->orderStages()
                ->where('stage', 'cad_approved')
                ->where('id', $submission->order_stage_id)
                ->first();

            if ($cadStage) {
                // Mark previous active stages as completed
                $order->orderStages()
                    ->where('is_active', true)
                    ->update([
                        'completed_at' => now(),
                        'is_active' => false,
                    ]);

                // Activate CAD stage
                $cadStage->update([
                    'status' => 'approved',
                    'is_active' => true,
                    'started_at' => $cadStage->started_at ?? now(),
                ]);
            }

            // Mark all other pending/under_review submissions for this stage as rejected
            OrderSubmission::where('order_id', $orderId)
                ->where('order_stage_id', $submission->order_stage_id)
                ->where('type', 'cad')
                ->where('id', '!=', $submissionId)
                ->whereIn('status', ['pending', 'under_review'])
                ->update(['status' => 'rejected']);

            return response()->json([
                'success' => true,
                'message' => 'CAD submission approved successfully',
                'submission' => $submission->fresh()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to approve CAD submission', [
                'order_id' => $orderId,
                'submission_id' => $submissionId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to approve submission: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject a CAD submission
     */
    public function reject(Request $request, $orderId, $submissionId)
    {
        $request->validate([
            'feedback' => 'required|string|max:1000',
        ]);

        try {
            $order = Order::findOrFail($orderId);

            // Ensure the order belongs to the authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $submission = OrderSubmission::where('id', $submissionId)
                ->where('order_id', $orderId)
                ->where('type', 'cad')
                ->whereIn('status', ['pending', 'under_review'])
                ->firstOrFail();

            // Update submission status
            $submission->update([
                'status' => 'rejected',
                'feedback' => $request->feedback,
                'reviewed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'CAD submission rejected. Admin can upload a new version.',
                'submission' => $submission->fresh()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to reject CAD submission', [
                'order_id' => $orderId,
                'submission_id' => $submissionId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to reject submission: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get submissions for customer view
     * For diamond_sourced, ring_status, and certification: return only latest
     * For cad: return all (for history)
     */
    public function getSubmissions($orderId, $stageType = 'cad')
    {
        try {
            $order = Order::findOrFail($orderId);

            // Ensure the order belongs to the authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            // For these types, return only the latest submission
            $singleSubmissionTypes = ['diamond_sourced', 'ring_status', 'certification'];

            if (in_array($stageType, $singleSubmissionTypes)) {
                $submission = OrderSubmission::where('order_id', $orderId)
                    ->where('type', $stageType)
                    ->orderBy('version', 'desc')
                    ->with('orderStage')
                    ->first();

                return response()->json([
                    'success' => true,
                    'submissions' => $submission ? [$submission] : []
                ]);
            } else {
                // For CAD and others, return all submissions
                $submissions = OrderSubmission::where('order_id', $orderId)
                    ->where('type', $stageType)
                    ->orderBy('version', 'desc')
                    ->with('orderStage')
                    ->get();

                return response()->json([
                    'success' => true,
                    'submissions' => $submissions
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch submissions: ' . $e->getMessage()
            ], 500);
        }
    }
}

