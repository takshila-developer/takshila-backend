<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderSubmission;
use App\Services\ImageUrlService;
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
                // Mark CAD stage as completed (no longer active once customer approves)
                $cadStage->update([
                    'status' => 'approved',
                    'is_active' => false,
                    'started_at' => $cadStage->started_at ?? now(),
                    'completed_at' => now(),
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
     * For cad: return all (for history) - including rejected, approved, pending, under_review
     */
    public function getSubmissions(Request $request, $orderId, $stageType = 'cad')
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

            // Get stageType from route parameter, fallback to 'cad' if not provided
            $stageType = $request->route('stageType') ?? $stageType ?? 'cad';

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
                // For CAD and others, return ALL submissions regardless of status
                // This includes: pending, under_review, approved, and rejected
                $submissions = OrderSubmission::where('order_id', $orderId)
                    ->where('type', $stageType)
                    ->orderBy('version', 'desc')
                    ->with('orderStage')
                    ->get();

                // Debug: Log submission count and statuses
                Log::info('Fetching CAD submissions for customer', [
                    'order_id' => $orderId,
                    'stage_type' => $stageType,
                    'total_count' => $submissions->count(),
                    'statuses' => $submissions->pluck('status')->toArray(),
                    'versions' => $submissions->pluck('version')->toArray()
                ]);

                // Format submissions to ensure file URLs are properly included
                $formattedSubmissions = $submissions->map(function ($submission) use ($orderId) {
                    $submissionData = $submission->toArray();
                    
                    // Handle files - could be array, JSON string, or null
                    $files = $submissionData['files'] ?? null;
                    
                    // If files is a JSON string, decode it
                    if (is_string($files)) {
                        $files = json_decode($files, true);
                    }
                    
                    // If files is null or empty, set to empty array
                    if (empty($files) || !is_array($files)) {
                        $files = [];
                    }
                    
                    // Log file information for debugging
                    Log::info('Processing submission files', [
                        'submission_id' => $submission->id,
                        'submission_version' => $submission->version,
                        'files_count' => count($files),
                        'files_structure' => !empty($files) ? array_keys($files[0] ?? []) : [],
                        'raw_files_type' => gettype($submissionData['files'] ?? null)
                    ]);
                    
                    // Process files and ensure URLs are properly formatted
                    if (!empty($files) && is_array($files)) {
                        $imageUrlService = new ImageUrlService();
                        $submissionData['files'] = array_map(function ($file) use ($imageUrlService, $submission) {
                            // Handle different file structures
                            // Old format might just have 'path', new format has 'path' and 'url'
                            if (is_string($file)) {
                                // If file is just a string (path), convert to array
                                $file = ['path' => $file];
                            }
                            
                            // Ensure file is an array
                            if (!is_array($file)) {
                                return $file;
                            }
                            
                            // If file has path but no URL, generate URL
                            if (isset($file['path'])) {
                                $file['url'] = $imageUrlService->getImageUrl($file['path']);
                                
                                // If name is missing, try to extract from path
                                if (!isset($file['name']) && isset($file['path'])) {
                                    $file['name'] = basename($file['path']);
                                }
                                
                                // If extension is missing, try to extract from path
                                if (!isset($file['extension']) && isset($file['path'])) {
                                    $pathInfo = pathinfo($file['path']);
                                    $file['extension'] = $pathInfo['extension'] ?? '';
                                }
                            }
                            
                            return $file;
                        }, $files);
                    } else {
                        $submissionData['files'] = [];
                    }
                    
                    return $submissionData;
                });

                return response()->json([
                    'success' => true,
                    'submissions' => $formattedSubmissions->values()->all() // Use values() to reset array keys
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to fetch submissions', [
                'order_id' => $orderId,
                'stage_type' => $stageType ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch submissions: ' . $e->getMessage()
            ], 500);
        }
    }
}

