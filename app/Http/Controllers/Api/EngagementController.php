<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EngagementService;
use App\Support\EngageableType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EngagementController extends Controller
{
    public function __construct(
        private readonly EngagementService $engagementService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $engageableType = (string) $request->route('engageableType', EngageableType::PRODUCT);
        $id = (int) $request->route('id');

        try {
            if (! EngageableType::isValid($engageableType)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid engageable type',
                ], 422);
            }

            return response()->json([
                'success' => true,
                'data' => $this->engagementService->listFor($engageableType, $id),
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => ucfirst($engageableType).' not found',
            ], 404);
        } catch (HttpException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error('Failed to fetch engagements', [
                'engageable_type' => $engageableType,
                'engageable_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch engagements',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $engageableType = (string) $request->route('engageableType', EngageableType::PRODUCT);
        $id = (int) $request->route('id');

        try {
            if (! EngageableType::isValid($engageableType)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid engageable type',
                ], 422);
            }

            $result = $this->engagementService->engage($request, $engageableType, $id);

            return response()->json($result['payload'], $result['status']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => ucfirst($engageableType).' not found',
            ], 404);
        } catch (HttpException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process engagement: '.$e->getMessage(),
            ], 500);
        }
    }

    public function storeUnified(Request $request): JsonResponse
    {
        try {
            $result = $this->engagementService->engageFromBody($request);

            return response()->json($result['payload'], $result['status']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Engageable resource not found',
            ], 404);
        } catch (HttpException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process engagement: '.$e->getMessage(),
            ], 500);
        }
    }
}
