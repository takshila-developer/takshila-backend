<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Hub\MarketingConsent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The "Send me design ideas and offers" switch in account settings. */
class MarketingConsentController extends Controller
{
    public function update(Request $request, MarketingConsent $consent): JsonResponse
    {
        $validated = $request->validate([
            'marketing_consent' => ['required', 'boolean'],
        ]);

        $user = $request->user();
        $consent->record($user, (bool) $validated['marketing_consent'], 'profile', $request);

        return response()->json([
            'success' => true,
            'message' => $user->marketing_consent ? 'You will get design ideas and offers.' : 'You will no longer get design ideas and offers.',
            'data' => [
                'user' => $user->fresh()->toApiAuthPayload(),
            ],
        ]);
    }
}
