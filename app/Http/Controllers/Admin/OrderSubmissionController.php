<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\IssueOrderCertificateJob;
use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Models\OrderSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\BlockchainApiService;
use App\Services\ImageUrlService;
use App\Services\Order\OrderItemTrackingService;
use App\Services\Order\OrderTrackingPipeline;
use App\Services\Order\OrderTrackingStepBuilder;
use App\Services\S3StorageService;
use App\Support\UploadSignature;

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
                    } elseif (! UploadSignature::matches($value, $extension)) {
                        $fail('The ' . $attribute . ' is not a valid ' . strtoupper($extension) . ' file.');
                    }
                },
            ],
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $orderItem = OrderItem::with(['order', 'product.category.parent'])->findOrFail($orderItemId);
            app(OrderItemTrackingService::class)->initialize($orderItem);
            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

            if (! $pipeline->hasStage(OrderStage::KEY_PRODUCT_APPROVAL)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product approval is not required for this product type.',
                ], 400);
            }

            $orderConfirmed = $orderItem->stages()
                ->whereIn('stage', [OrderStage::KEY_ORDER_CONFIRMED, 'order_placed'])
                ->where('status', 'completed')
                ->first();

            if (! $orderConfirmed) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order must be confirmed before submitting product approval files.',
                ], 400);
            }

            $cadStage = $orderItem->stages()
                ->whereIn('stage', [OrderStage::KEY_PRODUCT_APPROVAL, 'cad_approved', 'product_approval'])
                ->firstOrFail();

            app(OrderItemTrackingService::class)->markStageInProgress($cadStage);
            $cadStage->update(['is_active' => false]);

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

            app(\App\Services\PlatformNotificationDispatcher::class)
                ->submissionNeedsApproval($submission, $orderItem);

            app(\App\Services\Analytics\OrderAnalyticsService::class)
                ->cadSubmitted($orderItem->order, $orderItem, $submission);

            // Notify blockchain: CAD submitted = status 1
            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 1);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (cad)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Files submitted successfully. Waiting for customer review.',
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

    public function submitFinalProduct(Request $request, $orderItemId)
    {
        return $this->submitContent($request, $orderItemId, 'final_product');
    }

    public function submitProductVerified(Request $request, $orderItemId)
    {
        return $this->submitContent($request, $orderItemId, 'product_verified');
    }

    public function submitShipping(Request $request, $orderItemId)
    {
        return $this->submitContent($request, $orderItemId, 'shipping');
    }

    public function submitDelivered(Request $request, $orderItemId)
    {
        return $this->submitContent($request, $orderItemId, 'delivered');
    }

    public function submitProductionStage(Request $request, $orderItemId, int $orderStageId)
    {
        return $this->submitContent($request, $orderItemId, 'production_stage_'.$orderStageId);
    }

    /** @deprecated legacy route */
    public function submitDiamondSourced(Request $request, $orderItemId)
    {
        return $this->submitProductionStageByLegacyType($request, $orderItemId, 'diamond_sourced');
    }

    /** @deprecated legacy route */
    public function submitRingStatus(Request $request, $orderItemId)
    {
        return $this->submitProductionStageByLegacyType($request, $orderItemId, 'ring_status');
    }

    /** @deprecated legacy route */
    public function submitCertification(Request $request, $orderItemId)
    {
        return $this->submitProductVerified($request, $orderItemId);
    }

    private function submitProductionStageByLegacyType(Request $request, $orderItemId, string $legacyType): \Illuminate\Http\JsonResponse
    {
        $orderItem = OrderItem::with('stages')->findOrFail($orderItemId);
        $stage = $orderItem->stages->first(fn (OrderStage $s) => $s->submissionType() === $legacyType
            || $s->stage === $legacyType);

        if (! $stage) {
            return response()->json([
                'success' => false,
                'message' => 'No matching production stage found. Add a production step first.',
            ], 400);
        }

        return $this->submitContent($request, $orderItemId, $stage->submissionType());
    }

    private function submitContent(Request $request, $orderItemId, $type, bool $allowPdf = false)
    {
        $isShippingStage = $type === 'shipping';
        $isDeliveredStage = $type === 'delivered';
        $isTrackingStage = $isShippingStage || $isDeliveredStage;

        // Same media set used across CAD / production / final / certification steps.
        $stageMediaExtensions = [
            'jpg', 'jpeg', 'png', 'gif', 'webp',
            'mp4', 'mov', 'avi', 'mkv', 'webm',
            'pdf', 'zip', 'glb', 'stl',
        ];

        if ($isShippingStage) {
            $request->validate([
                'tracking_id' => 'nullable|string|max:2048',
                'tracking_number' => 'nullable|string|max:2048',
                'content' => 'nullable|string|max:5000',
                'label' => 'nullable|string|max:120',
            ]);

            $trackingId = trim((string) ($request->input('tracking_number') ?: $request->input('tracking_id') ?: ''));
            if ($trackingId === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide a tracking ID or tracking link.',
                ], 400);
            }
        } elseif ($isDeliveredStage) {
            // Delivered is a single confirmation action — no tracking/notes/files required.
            $request->validate([
                'content' => 'nullable|string|max:5000',
                'label' => 'nullable|string|max:120',
            ]);
        } else {
            // Validate: at least one of text or files must be provided
            $request->validate([
                'content' => 'nullable|string|max:5000',
                'label' => 'nullable|string|max:120',
                'files' => 'nullable|array|min:1',
                'files.*' => [
                    'file',
                    'max:102400', // 100MB max per file
                    function ($attribute, $value, $fail) use ($stageMediaExtensions) {
                        $extension = strtolower($value->getClientOriginalExtension());

                        if (! in_array($extension, $stageMediaExtensions, true)) {
                            $fail('The file must be an image, video, PDF, ZIP, GLB, or STL file.');
                        } elseif (! UploadSignature::matches($value, $extension)) {
                            $fail('The file is not a valid ' . strtoupper($extension) . ' file.');
                        }
                    },
                ],
            ]);

            // Ensure at least one is provided
            if (empty($request->input('content')) && ! $request->hasFile('files')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide at least text content or upload at least one file.',
                ], 400);
            }
        }

        try {
            $orderItem = OrderItem::with(['order', 'product.category.parent'])->findOrFail($orderItemId);
            app(OrderItemTrackingService::class)->initialize($orderItem);
            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

            if (! in_array($type, $pipeline->submissionTypesForOrderItem($orderItem), true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This submission type is not part of the tracking workflow for this order item.',
                ], 400);
            }

            $stage = $orderItem->stages->first(fn (OrderStage $s) => $s->submissionType() === $type);

            if (! $stage && str_starts_with($type, 'production_stage_')) {
                $stageId = (int) str_replace('production_stage_', '', $type);
                $stage = $orderItem->stages->firstWhere('id', $stageId);
            }

            if (! $stage) {
                $legacyMap = [
                    'product_verified' => [OrderStage::KEY_PRODUCT_VERIFIED, 'certification'],
                    'final_product' => [OrderStage::KEY_FINAL_PRODUCT],
                    'shipping' => [OrderStage::KEY_SHIPPING],
                    'delivered' => [OrderStage::KEY_DELIVERED],
                ];
                foreach ($legacyMap[$type] ?? [] as $key) {
                    $stage = $orderItem->stages->firstWhere('stage', $key);
                    if ($stage) {
                        break;
                    }
                }
            }

            if (! $stage) {
                return response()->json([
                    'success' => false,
                    'message' => 'This stage was not set up for this order item.',
                ], 400);
            }

            $stepBuilder = new OrderTrackingStepBuilder($pipeline);
            if (! $stepBuilder->canTransitionTo($orderItem, $stage->stage)) {
                $hubIncomplete = in_array($stage->systemKey(), [
                    OrderStage::KEY_FINAL_PRODUCT,
                    OrderStage::KEY_PRODUCT_VERIFIED,
                    OrderStage::KEY_SHIPPING,
                    OrderStage::KEY_DELIVERED,
                ], true) && ! app(OrderItemTrackingService::class)->isProductionHubComplete($orderItem);

                return response()->json([
                    'success' => false,
                    'message' => $hubIncomplete
                        ? 'Cannot proceed. Complete In Production first to unlock this stage.'
                        : 'This stage is locked. Complete the previous step first.',
                ], 400);
            }

            if ($stage->status === 'pending') {
                app(OrderItemTrackingService::class)->markStageInProgress($stage);
            }

            if ($request->filled('label') && $stage->isCustomProduction()) {
                $stage->update(['label' => trim($request->input('label'))]);
            }

            // Get the latest version number for this stage
            $latestSubmission = OrderSubmission::where('order_item_id', $orderItemId)
                ->where('order_stage_id', $stage->id)
                ->where('type', $type)
                ->orderBy('version', 'desc')
                ->first();

            $nextVersion = $latestSubmission ? $latestSubmission->version + 1 : 1;

            $uploadedFiles = [];
            $contentText = $isDeliveredStage ? null : $request->input('content');
            $trackingId = $isShippingStage
                ? trim((string) ($request->input('tracking_number') ?: $request->input('tracking_id') ?: ''))
                : '';

            // Shipping / delivered: no media uploads.
            if ($isTrackingStage) {
                $request->files->remove('files');
            }

            // Handle multiple file uploads (videos/images)
            if (! $isTrackingStage && $request->hasFile('files')) {
                $s3Service = new S3StorageService();
                $imageUrlService = new ImageUrlService();

                foreach ($request->file('files') as $file) {
                    try {
                        $extension = strtolower($file->getClientOriginalExtension());
                        // Determine file type for preview / customer display
                        if (in_array($extension, ['mp4', 'mov', 'avi', 'mkv', 'webm'], true)) {
                            $fileType = 'video';
                        } elseif (in_array($extension, ['glb', 'stl'], true)) {
                            $fileType = '3d';
                        } elseif (in_array($extension, ['pdf', 'zip'], true)) {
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
                'type' => $stage->submissionType(),
                'version' => $nextVersion,
                'files' => ! empty($uploadedFiles) ? $uploadedFiles : null,
                'notes' => $contentText,
                'status' => 'approved', // Auto-approved, no customer review needed
                'submitted_at' => now(),
            ]);

            if ($isShippingStage && $trackingId !== '') {
                $trackingInfo = is_array($orderItem->tracking_info) ? $orderItem->tracking_info : [];
                $trackingInfo['tracking_number'] = $trackingId;
                if ($contentText) {
                    $trackingInfo['tracking_details'] = $contentText;
                }
                $orderItem->update(['tracking_info' => $trackingInfo]);
            }

            app(OrderItemTrackingService::class)->completeStage($stage->fresh());

            if ($isShippingStage) {
                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->orderItemShipped($orderItem->fresh(['order.user']), $trackingId !== '' ? $trackingId : null);
                app(\App\Services\Analytics\OrderAnalyticsService::class)
                    ->itemShipped($orderItem->fresh('order'), $trackingId !== '' ? $trackingId : null);
            }

            if ($isDeliveredStage) {
                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->orderItemDelivered($orderItem->fresh(['order.user']));
                app(\App\Services\Analytics\OrderAnalyticsService::class)
                    ->itemDelivered($orderItem->fresh('order'));
            }

            // Notify blockchain of the reached stage. Maps local submission
            // types to the gateway ORDER_STATUSES enum:
            // QualityChecked(4), Shipped(5), Delivered(6).
            $blockchainStatusMap = [
                'product_verified' => 4,
                'certification' => 4,
                'shipping' => 5,
                'delivered' => 6,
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

            // On delivery, mint the certificate of authenticity / digital twin NFT
            // in the background so this request returns without waiting on IPFS + chain.
            if ($type === 'delivered') {
                IssueOrderCertificateJob::dispatch($orderItem->order);
            }

            $stageLabel = $stage->label ?? ucfirst(str_replace('_', ' ', $type));

            return response()->json([
                'success' => true,
                'message' => $stage->isCustomProduction()
                    ? $stageLabel.' submitted successfully.'
                    : $stageLabel.' content submitted successfully.',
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

