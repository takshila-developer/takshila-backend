<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckoutSession;
use App\Services\DiscountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutDiscountController extends Controller
{
    public function __construct(private DiscountService $discounts)
    {
    }

    public function apply(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'code' => 'required|string|max:64',
                'affiliate_ref' => 'nullable|string|max:64',
                'exact' => 'sometimes|boolean',
            ]);

            $session = $this->activeSession($request);
            $payload = $this->discounts->applyToCheckoutSession(
                $session,
                $request->user(),
                $data['code'],
                $data['affiliate_ref'] ?? null,
                (bool) ($data['exact'] ?? false)
            );

            return response()->json([
                'success' => true,
                'message' => 'Discount applied',
                'data' => $payload,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to apply discount',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function remove(Request $request): JsonResponse
    {
        try {
            $session = $this->activeSession($request);
            $payload = $this->discounts->clearFromCheckoutSession($session, $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Discount removed',
                'data' => $payload,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove discount',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function preview(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'code' => 'required|string|max:64',
                'subtotal' => 'required|numeric|min:0',
            ]);

            $result = $this->discounts->evaluate(
                $data['code'],
                $request->user(),
                (float) $data['subtotal']
            );

            return response()->json([
                'success' => true,
                'message' => 'Discount is valid',
                'data' => [
                    'code' => $result['discount']->code,
                    'name' => $result['discount']->name,
                    'kind' => $result['discount']->kind,
                    'discount_type' => $result['discount']->discount_type,
                    'discount_value' => (float) $result['discount']->discount_value,
                    'discount_amount' => $result['discount_amount'],
                    'subtotal' => $result['subtotal'],
                    'total' => $result['total'],
                    'affiliate_ref' => $result['affiliate_ref'],
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Invalid discount',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    private function activeSession(Request $request): CheckoutSession
    {
        $session = CheckoutSession::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'INITIATED')
            ->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'code' => ['No active checkout session found.'],
            ]);
        }

        if ($session->expires_at && now()->greaterThan($session->expires_at)) {
            $session->update(['status' => 'EXPIRED']);

            throw ValidationException::withMessages([
                'code' => ['Checkout session has expired.'],
            ]);
        }

        return $session;
    }
}
