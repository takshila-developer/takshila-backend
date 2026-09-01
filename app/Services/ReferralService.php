<?php

namespace App\Services;

use App\Models\AffiliateAccount;
use App\Models\Discount;
use App\Models\User;

class ReferralService
{
    public function normalize(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $code) ?? '');
    }

    public function frontendBaseUrl(): string
    {
        return rtrim((string) env('API_FRONTEND_URL', config('app.url')), '/');
    }

    public function shareUrl(User $user): string
    {
        $code = $this->ensureCode($user);

        return $this->frontendBaseUrl().'/signup?ref='.urlencode($code);
    }

    public function sharePath(User $user): string
    {
        return '/signup?ref='.$this->ensureCode($user);
    }

    public function ensureCode(User $user): string
    {
        if (filled($user->referral_code)) {
            return $user->referral_code;
        }

        $user->forceFill([
            'referral_code' => User::generateReferralCode($user->username ?: $user->name),
        ])->save();

        return $user->referral_code;
    }

    public function findReferrer(?string $code): ?User
    {
        $normalized = $this->normalize($code);

        if ($normalized === '') {
            return null;
        }

        $byCode = User::query()
            ->whereRaw('UPPER(referral_code) = ?', [$normalized])
            ->first();

        if ($byCode) {
            return $byCode;
        }

        $affiliate = AffiliateAccount::query()
            ->whereRaw('UPPER(slug) = ?', [$normalized])
            ->where('status', AffiliateAccount::STATUS_ACTIVE)
            ->first();

        if ($affiliate?->user) {
            return $affiliate->user;
        }

        // Product share links use affiliate promo codes as ?ref=CODE
        $discount = Discount::query()
            ->whereRaw('UPPER(code) = ?', [$normalized])
            ->where('kind', Discount::KIND_AFFILIATE)
            ->where('status', Discount::STATUS_ACTIVE)
            ->whereNotNull('owner_user_id')
            ->first();

        return $discount?->owner;
    }

    public function attributeSignup(User $user, ?string $code): void
    {
        if ($user->referred_by_user_id) {
            return;
        }

        $referrer = $this->findReferrer($code);

        if (! $referrer || (int) $referrer->id === (int) $user->id) {
            return;
        }

        $user->forceFill([
            'referred_by_user_id' => $referrer->id,
            'referral_attributed_at' => now(),
            'signup_discount_id' => $this->signupDiscount()?->id,
        ])->save();
    }

    public function signupDiscount(): ?Discount
    {
        return Discount::query()
            ->where('status', Discount::STATUS_ACTIVE)
            ->where('kind', Discount::KIND_PROMO)
            ->whereIn('scope', [Discount::SCOPE_SIGNUP, Discount::SCOPE_BOTH])
            ->orderByRaw("CASE WHEN UPPER(code) = 'SIGNUP15' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();
    }
}
