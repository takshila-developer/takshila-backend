<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Services\Order\OrderItemTrackingService;
use App\Support\UploadSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderProductionStageController extends Controller
{
    public function store(Request $request, int $orderItemId): JsonResponse
    {
        $request->validate([
            'label' => 'required|string|max:120',
            'content' => 'nullable|string|max:5000',
            'files' => 'nullable|array|min:1',
            'files.*' => [
                'file',
                'max:102400',
                function ($attribute, $value, $fail) {
                    $extension = strtolower($value->getClientOriginalExtension());
                    $allowedExtensions = [
                        'jpg', 'jpeg', 'png', 'gif', 'webp',
                        'mp4', 'mov', 'avi', 'mkv', 'webm',
                        'pdf', 'zip', 'glb', 'stl',
                    ];

                    if (! in_array($extension, $allowedExtensions, true)) {
                        $fail('Each file must be an image, video, PDF, ZIP, GLB, or STL.');
                    } elseif (! UploadSignature::matches($value, $extension)) {
                        $fail('The file is not a valid ' . strtoupper($extension) . ' file.');
                    }
                },
            ],
        ]);

        if (! $request->filled('content') && ! $request->hasFile('files')) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide notes or at least one media file.',
            ], 400);
        }

        try {
            $orderItem = OrderItem::with('stages')->findOrFail($orderItemId);
            app(OrderItemTrackingService::class)->initialize($orderItem);

            $stage = app(OrderItemTrackingService::class)->addCustomProductionStage(
                $orderItem,
                $request->input('label')
            );

            return app(OrderSubmissionController::class)->submitProductionStage(
                $request,
                $orderItemId,
                $stage->id
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add production stage: '.$e->getMessage(),
            ], 500);
        }
    }

    public function completeHub(Request $request, int $orderItemId): JsonResponse
    {
        try {
            $orderItem = OrderItem::with(['stages', 'submissions'])->findOrFail($orderItemId);
            app(OrderItemTrackingService::class)->initialize($orderItem);
            $orderItem->refresh()->load(['stages', 'submissions']);

            app(OrderItemTrackingService::class)->completeProductionHub($orderItem);

            return response()->json([
                'success' => true,
                'message' => 'In Production marked complete.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete In Production: '.$e->getMessage(),
            ], 500);
        }
    }
}
