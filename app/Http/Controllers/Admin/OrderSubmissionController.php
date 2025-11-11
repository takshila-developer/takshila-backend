<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStage;
use App\Models\OrderSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\S3StorageService;
use App\Services\ImageUrlService;

class OrderSubmissionController extends Controller
{
    /**
     * Submit CAD files for an order stage
     */
    public function submitCad(Request $request, $orderId)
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
            $order = Order::findOrFail($orderId);

            // Check if order_placed stage exists (CAD can be submitted after order is placed)
            $orderPlacedStage = $order->orderStages()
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
            $cadStage = $order->orderStages()
                ->where('stage', 'cad_approved')
                ->first();

            if (!$cadStage) {
                // Create CAD stage but mark as pending (not active yet)
                $cadStage = $order->orderStages()->create([
                    'stage' => 'cad_approved',
                    'status' => 'pending',
                    'started_at' => now(),
                    'is_active' => false, // Not active until customer approves
                ]);
            }

            // Get the latest version number for this stage
            $latestSubmission = OrderSubmission::where('order_id', $orderId)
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
                    $fileName = 'orders/' . $orderId . '/cad/v' . $nextVersion . '/' . uniqid() . '.' . $file->getClientOriginalExtension();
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
                        'order_id' => $orderId,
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
                'order_id' => $orderId,
                'order_stage_id' => $cadStage->id,
                'type' => 'cad',
                'version' => $nextVersion,
                'files' => $uploadedFiles,
                'notes' => $request->notes,
                'status' => 'under_review', // Changed to under_review
                'submitted_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'CAD files submitted successfully. Waiting for customer review.',
                'submission' => $submission->load('orderStage')
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to submit CAD files', [
                'order_id' => $orderId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit CAD files: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get submissions for an order stage
     */
    public function getSubmissions($orderId, $stageType = 'cad')
    {
        try {
            $order = Order::findOrFail($orderId);

            $submissions = OrderSubmission::where('order_id', $orderId)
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

