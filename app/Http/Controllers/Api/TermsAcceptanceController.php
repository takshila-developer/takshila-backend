<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** "I agree to the Terms of Service" for signed-in users who haven't accepted the current Terms yet (TAK-158). */
class TermsAcceptanceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'terms_accepted' => ['required', 'accepted'],
            ]);

            $user = $request->user();
            if (! $user->hasAcceptedCurrentTerms()) {
                $user->acceptCurrentTerms();
            }

            return response()->json([
                'success' => true,
                'message' => 'Terms accepted',
                'data' => [
                    'terms_accepted' => true,
                    'terms_version' => $user->terms_version,
                    'accepted_at' => $user->terms_accepted_at?->toIso8601String(),
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Please tick the box to accept the Terms of Service.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Terms acceptance failed: '.$e->getMessage(), [
                'user_id' => $request->user()?->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Could not save your acceptance. Please try again.',
            ], 500);
        }
    }
}
