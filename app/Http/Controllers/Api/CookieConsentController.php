<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CookieConsent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CookieConsentController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'consent_id' => ['required', 'uuid'],
                'policy_version' => ['required', 'integer', 'min:1', 'max:65535'],
                'analytics' => ['required', 'boolean'],
                'session_replay' => ['required', 'boolean'],
                'action' => ['required', 'string', Rule::in(CookieConsent::ACTIONS)],
            ]);

            $consent = CookieConsent::create([
                'consent_id' => $validated['consent_id'],
                'user_id' => $request->user('sanctum')?->id,
                'policy_version' => $validated['policy_version'],
                'analytics' => $validated['analytics'],
                'session_replay' => $validated['analytics'] && $validated['session_replay'],
                'action' => $validated['action'],
                'user_agent' => Str::limit((string) $request->userAgent(), 509) ?: null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cookie consent recorded',
                'data' => [
                    'consent_id' => $consent->consent_id,
                    'recorded_at' => $consent->created_at?->toIso8601String(),
                ],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Cookie consent store API error: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to record cookie consent',
            ], 500);
        }
    }
}
