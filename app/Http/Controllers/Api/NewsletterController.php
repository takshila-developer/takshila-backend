<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterWelcomeMail;
use App\Models\NewsletterSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['sometimes', 'required', 'email', 'max:255'],
        ]);
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication is required to subscribe.',
            ], 401);
        }

        $email = strtolower(trim((string) $user->email));

        if ($email === '') {
            return response()->json([
                'success' => false,
                'message' => 'Your account does not have an email address to subscribe.',
            ], 422);
        }

        if (
            isset($validated['email'])
            && strtolower(trim($validated['email'])) !== $email
        ) {
            return response()->json([
                'success' => false,
                'message' => 'The newsletter email must match your signed-in account.',
            ], 422);
        }

        $subscription = NewsletterSubscription::withTrashed()
            ->where('user_id', $user->id)
            ->first();

        $emailConflict = NewsletterSubscription::withTrashed()
            ->where('email', $email)
            ->where('user_id', '<>', $user->id)
            ->exists();
        if ($emailConflict) {
            return response()->json([
                'success' => false,
                'message' => 'This email is already associated with another newsletter subscription.',
            ], 409);
        }

        if (
            $subscription
            && ! $subscription->trashed()
            && $subscription->welcome_email_sent_at
            && $subscription->welcome_email_mailer
            && ! in_array($subscription->welcome_email_mailer, ['log', 'array'], true)
        ) {
            if ($subscription->email !== $email) {
                $subscription->update(['email' => $email]);
            }

            return response()->json([
                'success' => true,
                'subscribed' => true,
                'message' => 'You are already subscribed to the Takshila Journal.',
            ]);
        }

        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            Log::warning('Newsletter subscription email was not sent because the configured mailer does not deliver email.', [
                'user_id' => $user->id,
                'mailer' => $mailer,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Email delivery is not configured. Set MAIL_MAILER to a delivery transport and try again.',
            ], 503);
        }

        $unsubscribeToken = Str::random(64);
        if ($subscription) {
            $subscription->email = $email;
            $subscription->unsubscribe_token_hash = hash('sha256', $unsubscribeToken);
            $subscription->welcome_email_sent_at = null;
            $subscription->restore();
        } else {
            $subscription = NewsletterSubscription::create([
                'user_id' => $user->id,
                'email' => $email,
                'unsubscribe_token_hash' => hash('sha256', $unsubscribeToken),
            ]);
        }

        $unsubscribeUrl = URL::signedRoute('newsletter.unsubscribe', [
            'subscription' => $subscription->id,
            'token' => $unsubscribeToken,
        ]);

        try {
            Mail::to($email)->send(new NewsletterWelcomeMail($user, $unsubscribeUrl));
        } catch (\Throwable $e) {
            Log::error('Newsletter welcome email failed', [
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'subscribed' => true,
                'message' => 'Your subscription was saved, but the welcome email could not be sent. Please try again.',
            ], 502);
        }

        $subscription->forceFill([
            'welcome_email_sent_at' => now(),
            'welcome_email_mailer' => $mailer,
        ])->save();

        return response()->json([
            'success' => true,
            'subscribed' => true,
            'message' => 'You are subscribed to the Takshila Newsletter.',
        ], 201);
    }

    public function unsubscribe(int $subscription, string $token): JsonResponse
    {
        $record = NewsletterSubscription::withTrashed()->find($subscription);
        if (! $record || ! hash_equals($record->unsubscribe_token_hash, hash('sha256', $token))) {
            return response()->json([
                'success' => false,
                'message' => 'This unsubscribe link is invalid or no longer active.',
            ], 404);
        }

        if (! $record->trashed()) {
            $record->delete();
        }

        return response()->json([
            'success' => true,
            'subscribed' => false,
            'message' => 'You have been unsubscribed from the Takshila Journal.',
        ]);
    }
}
