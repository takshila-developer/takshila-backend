<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Models\OrderSubmission;
use App\Services\BlockchainApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\ImageUrlService;
use App\Services\Order\OrderItemTrackingService;
use App\Services\Order\OrderTrackingPipeline;
use App\Services\S3StorageService;

class OrderSubmissionController extends Controller
{
    /**
     * Submit CAD files for an order stage
     */
    public function submitCad(Request $request, $orderItemId)
    {
        // Custom validation for files including STL
        $request->validate([
            'files' => 'required|array|min:1',
            'files.*' => [
                'file',
                'max:10240', // 10MB max
                function ($attribute, $value, $fail) {
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'zip', 'glb', 'stl'];
                    $extension = strtolower($value->getClientOriginalExtension());

                    if (!in_array($extension, $allowedExtensions)) {
                        $fail('The ' . $attribute . ' must be a file of type: ' . implode(', ', $allowedExtensions) . '.');
                    }
                },
            ],
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $orderItem = OrderItem::with(['order', 'product.category.parent'])->findOrFail($orderItemId);
            app(OrderItemTrackingService::class)->initialize($orderItem);
            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

            if (! $pipeline->hasStage('cad_approved')) {
                return response()->json([
                    'success' => false,
                    'message' => 'CAD submission is not required for this product type.',
                ], 400);
            }

            // Check if order_placed stage exists (CAD can be submitted after order is placed)
            $orderPlacedStage = $orderItem->stages()
                ->where('stage', 'order_placed')
                ->where('is_active', false) // Completed
                ->first();

            if (!$orderPlacedStage) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order must be placed before submitting CAD files.'
                ], 400);
            }

            // Get or create CAD approved stage (but keep it as pending until customer approves)
            $cadStage = $orderItem->stages()
                ->where('stage', 'cad_approved')
                ->first();

            if (!$cadStage) {
                // Create CAD stage but mark as pending (not active yet)
                $cadStage = $orderItem->stages()->create([
                    'stage' => 'cad_approved',
                    'status' => 'pending',
                    'started_at' => now(),
                    'is_active' => false, // Not active until customer approves
                ]);
            }

            // Get the latest version number for this stage
            $latestSubmission = OrderSubmission::where('order_item_id', $orderItemId)
                ->where('order_stage_id', $cadStage->id)
                ->where('type', 'cad')
                ->orderBy('version', 'desc')
                ->first();

            $nextVersion = $latestSubmission ? $latestSubmission->version + 1 : 1;

            // Upload files
            $s3Service = new S3StorageService();
            $imageUrlService = new ImageUrlService();
            $uploadedFiles = [];

            foreach ($request->file('files') as $file) {
                try {
                    $fileName = 'orders/' . $orderItem->order_number . '/items/' . $orderItemId . '/cad/v' . $nextVersion . '/' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $fileContent = file_get_contents($file->getRealPath());

                    $storageResult = $s3Service->storeFile($fileName, $fileContent, 'public');

                    if ($storageResult['success']) {
                        $uploadedFiles[] = [
                            'path' => $storageResult['path'],
                            'url' => $imageUrlService->getImageUrl($storageResult['path']),
                            'name' => $file->getClientOriginalName(),
                            'size' => $file->getSize(),
                            'extension' => strtolower($file->getClientOriginalExtension()),
                        ];
                    } else {
                        throw new \Exception('Failed to upload file: ' . $storageResult['error']);
                    }
                } catch (\Exception $e) {
                    Log::error('CAD file upload failed', [
                        'order_item_id' => $orderItemId,
                        'error' => $e->getMessage()
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to upload file: ' . $e->getMessage()
                    ], 500);
                }
            }

            // Create submission with "under_review" status
            $submission = OrderSubmission::create([
                'order_item_id' => $orderItemId,
                'order_stage_id' => $cadStage->id,
                'type' => 'cad',
                'version' => $nextVersion,
                'files' => $uploadedFiles,
                'notes' => $request->notes,
                'status' => 'under_review', // Changed to under_review
                'submitted_at' => now(),
            ]);

            // Notify blockchain: CAD submitted = status 1
            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 1);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (cad)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'CAD files submitted successfully. Waiting for customer review.',
                'submission' => $submission->load('orderStage')
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to submit CAD files', [
                'order_item_id' => $orderItemId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit CAD files: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit Diamond Sourced content (text, video, or audio)
     */
    public function submitDiamondSourced(Request $request, $orderItemId)
    {
        return $this->submitContent($request, $orderItemId, 'diamond_sourced');
    }

    /**
     * Submit Ring Status content (text, video, or audio)
     */
    public function submitRingStatus(Request $request, $orderItemId)
    {
        return $this->submitContent($request, $orderItemId, 'ring_status');
    }

    /**
     * Submit Certification content (text, video, or audio)
     */
    public function submitCertification(Request $request, $orderItemId)
    {
        return $this->submitContent($request, $orderItemId, 'certification');
    }

    /**
     * Generic method to submit content (text, video, or audio) for a stage
     * Now allows text + multiple files (images/videos) at the same time
     */
    private function submitContent(Request $request, $orderItemId, $type)
    {
        // Validate: at least one of text or files must be provided
        $request->validate([
            'content' => 'nullable|string|max:5000',
            'files' => 'nullable|array|min:1',
            'files.*' => [
                'file',
                'max:102400', // 100MB max per file
                function ($attribute, $value, $fail) use ($type) {
                    $extension = strtolower($value->getClientOriginalExtension());
                    
                    // Certification allows PDF in addition to video/image
                    if ($type === 'certification') {
                        $allowedExtensions = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
                        if (!in_array($extension, $allowedExtensions)) {
                            $fail('The file must be a video (mp4, mov, avi, mkv, webm), image (jpg, jpeg, png, gif, webp), or PDF file.');
                        }
                    } else {
                        $allowedExtensions = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
                        if (!in_array($extension, $allowedExtensions)) {
                            $fail('The file must be a video (mp4, mov, avi, mkv, webm) or image (jpg, jpeg, png, gif, webp) file.');
                        }
                    }
                },
            ],
        ]);

        // Ensure at least one is provided
        if (empty($request->input('content')) && !$request->hasFile('files')) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide at least text content or upload at least one file.'
            ], 400);
        }

        try {
            $orderItem = OrderItem::with(['order', 'product.category.parent'])->findOrFail($orderItemId);
            app(OrderItemTrackingService::class)->initialize($orderItem);
            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

            if (! in_array($type, $pipeline->submissionTypes(), true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This submission type is not part of the tracking workflow for this product.',
                ], 400);
            }

            $stageName = match ($type) {
                'diamond_sourced' => 'diamond_sourced',
                'ring_status' => $pipeline->hasStage('in_production') ? 'in_production' : 'ring_in_production',
                'certification' => 'certification',
                default => $type,
            };

            // Get or create the stage
            $stage = $orderItem->stages()
                ->where('stage', $stageName)
                ->first();

            if (!$stage) {
                // Create stage if it doesn't exist
                $stage = $orderItem->stages()->create([
                    'stage' => $stageName,
                    'status' => 'in_progress',
                    'started_at' => now(),
                    'is_active' => true,
                ]);
            }

            // Get the latest version number for this stage
            $latestSubmission = OrderSubmission::where('order_item_id', $orderItemId)
                ->where('order_stage_id', $stage->id)
                ->where('type', $type)
                ->orderBy('version', 'desc')
                ->first();

            $nextVersion = $latestSubmission ? $latestSubmission->version + 1 : 1;

            $uploadedFiles = [];
            $contentText = $request->input('content');

            // Handle multiple file uploads (videos/images)
            if ($request->hasFile('files')) {
                $s3Service = new S3StorageService();
                $imageUrlService = new ImageUrlService();

                foreach ($request->file('files') as $file) {
                    try {
                        $extension = strtolower($file->getClientOriginalExtension());
                        // Determine file type: video, image, or document (PDF)
                        if (in_array($extension, ['mp4', 'mov', 'avi', 'mkv', 'webm'])) {
                            $fileType = 'video';
                        } elseif (in_array($extension, ['pdf'])) {
                            $fileType = 'document';
                        } else {
                            $fileType = 'image';
                        }
                        $fileName = 'orders/' . $orderItem->order_number . '/items/' . $orderItemId . '/' . $type . '/v' . $nextVersion . '/' . uniqid() . '.' . $extension;
                        $fileContent = file_get_contents($file->getRealPath());

                        $storageResult = $s3Service->storeFile($fileName, $fileContent, 'public');

                        if ($storageResult['success']) {
                            $uploadedFiles[] = [
                                'path' => $storageResult['path'],
                                'url' => $imageUrlService->getImageUrl($storageResult['path']),
                                'name' => $file->getClientOriginalName(),
                                'size' => $file->getSize(),
                                'extension' => $extension,
                                'type' => $fileType,
                            ];
                        } else {
                            throw new \Exception('Failed to upload file: ' . $storageResult['error']);
                        }
                    } catch (\Exception $e) {
                        Log::error($type . ' file upload failed', [
                            'order_item_id' => $orderItemId,
                            'error' => $e->getMessage()
                        ]);
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to upload file: ' . $e->getMessage()
                        ], 500);
                    }
                }
            }

            // Create submission with text and/or files
            $submission = OrderSubmission::create([
                'order_item_id' => $orderItemId,
                'order_stage_id' => $stage->id,
                'type' => $type,
                'version' => $nextVersion,
                'files' => !empty($uploadedFiles) ? $uploadedFiles : null,
                'notes' => $contentText,
                'status' => 'approved', // Auto-approved, no customer review needed
                'submitted_at' => now(),
            ]);

            // Mark the stage as completed since these stages don't require customer approval
            if ($stage->is_active) {
                $stage->update([
                    'is_active' => false,
                    'completed_at' => now(),
                    'status' => 'completed',
                ]);
            }

            // Notify blockchain for diamond_sourced (2) and certification (4)
            $blockchainStatusMap = [
                'diamond_sourced' => 2,
                'certification'   => 4,
            ];
            if (isset($blockchainStatusMap[$type])) {
                try {
                    (new BlockchainApiService())->updateOrderStatus(
                        $orderItem->order->order_number,
                        $blockchainStatusMap[$type]
                    );
                } catch (\Exception $e) {
                    Log::error('Blockchain status update failed (' . $type . ')', ['error' => $e->getMessage()]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => ucfirst(str_replace('_', ' ', $type)) . ' content submitted successfully.',
                'submission' => $submission->load('orderStage')
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to submit ' . $type, [
                'order_item_id' => $orderItemId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit content: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get submissions for an order stage
     */
    public function getSubmissions($orderItemId, $stageType = 'cad')
    {
        try {
            $orderItem = OrderItem::findOrFail($orderItemId);

            $submissions = OrderSubmission::where('order_item_id', $orderItemId)
                ->where('type', $stageType)
                ->orderBy('version', 'desc')
                ->with('orderStage')
                ->get();

            return response()->json([
                'success' => true,
                'submissions' => $submissions
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch submissions: ' . $e->getMessage()
            ], 500);
        }
    }
}

