<?php

namespace App\Services;

use App\Models\AffiliateAccount;
use App\Models\Discount;
use App\Models\User;
use App\Support\UserPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class AffiliateSignupService
{
    public function __construct(
        private ReferralService $referrals
    ) {}

    /**
     * @return array{suggested_slug: string, already_affiliate: bool, account: ?AffiliateAccount, defaults: array}
     */
    public function statusFor(User $user): array
    {
        $account = $user->affiliateAccount;

        return [
            'suggested_slug' => $this->suggestSlug($user),
            'already_affiliate' => (bool) $account,
            'account' => $account,
            'defaults' => [
                'commission_percentage' => (float) config('affiliate.default_commission_percentage', 0),
                'discount_percentage' => (float) config('affiliate.default_discount_percentage', 5),
                'role_commission_percentage' => 1,
            ],
        ];
    }

    /**
     * Idempotent: ensure the user has an active affiliate account, role, and starter promo.
     * Promo code matches their referral_code when possible (one code for share URL + checkout).
     *
     * @return array{account: AffiliateAccount, discount: ?Discount}
     */
    public function ensureForUser(User $user): array
    {
        return DB::transaction(function () use ($user) {
            $user->refresh();
            $referralCode = $this->referrals->ensureCode($user);

            $account = AffiliateAccount::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $account) {
                $slug = $this->slugFromReferral($referralCode) ?: $this->suggestSlug($user);
                $slug = $this->uniqueSlug($slug, $user->id);

                $commissionPct = (float) config('affiliate.default_commission_percentage', 0);

                $account = AffiliateAccount::create(array_merge([
                    'user_id' => $user->id,
                    'slug' => $slug,
                    'status' => AffiliateAccount::STATUS_ACTIVE,
                    'default_commission_type' => AffiliateAccount::COMMISSION_PERCENTAGE,
                    'default_commission_value' => $commissionPct,
                    'payout_method' => AffiliateAccount::PAYOUT_MANUAL,
                    'payout_details' => null,
                    'balance_pending' => 0,
                    'balance_available' => 0,
                    'balance_paid' => 0,
                    'lifetime_sales' => 0,
                ], AffiliateAccount::defaultReferralLimits()));
            } elseif ($account->status !== AffiliateAccount::STATUS_ACTIVE) {
                // Auto-provisioned users stay earnable; admin can still suspend later.
                $account->update(['status' => AffiliateAccount::STATUS_ACTIVE]);
            }

            UserPermissions::syncAffiliateRole($user, true);
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            $discount = $this->ensureStarterDiscount($user, $account, $referralCode);

            return [
                'account' => $account->fresh(),
                'discount' => $discount,
            ];
        });
    }

    /**
     * Best-effort ensure (never throws to callers like User observers).
     */
    public function ensureForUserQuietly(User $user): void
    {
        try {
            $this->ensureForUser($user);
        } catch (\Throwable $e) {
            Log::warning('Affiliate auto-provision failed for user '.$user->id.': '.$e->getMessage());
        }
    }

    /**
     * @deprecated Self-serve signup — accounts are created automatically. Kept for API compatibility.
     *
     * @param  array{slug?: string, payout_method?: string|null, payout_notes?: string|null}  $input
     * @return array{account: AffiliateAccount, discount: ?Discount}
     */
    public function signup(User $user, array $input = []): array
    {
        return $this->ensureForUser($user);
    }

    public function suggestSlug(User $user): string
    {
        $referral = $this->referrals->normalize($user->referral_code);
        if ($referral !== '') {
            return $this->uniqueSlug(Str::lower($referral), $user->id);
        }

        $base = Str::lower(Str::slug((string) ($user->username ?: $user->name), '_'));
        $base = preg_replace('/[^a-z0-9_-]+/', '', $base) ?: 'affiliate';
        $base = Str::limit($base, 48, '');

        return $this->uniqueSlug($base, $user->id);
    }

    private function slugFromReferral(string $referralCode): ?string
    {
        $normalized = Str::lower($this->referrals->normalize($referralCode));

        return $normalized !== '' ? Str::limit($normalized, 64, '') : null;
    }

    private function uniqueSlug(string $base, int $userId): string
    {
        $candidate = $base !== '' ? $base : 'affiliate';
        $i = 1;

        while (
            AffiliateAccount::query()
                ->where('slug', $candidate)
                ->where('user_id', '!=', $userId)
                ->exists()
        ) {
            $candidate = Str::limit($base, 40, '').'_'.$i;
            $i++;
            if ($i > 99) {
                $candidate = 'aff_'.$userId.'_'.Str::lower(Str::random(4));
                break;
            }
        }

        return $candidate;
    }

    private function ensureStarterDiscount(
        User $user,
        AffiliateAccount $account,
        string $referralCode
    ): ?Discount {
        $existing = Discount::query()
            ->where('owner_user_id', $user->id)
            ->where('kind', Discount::KIND_AFFILIATE)
            ->where('status', Discount::STATUS_ACTIVE)
            ->orderBy('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $code = $this->referrals->normalize($referralCode) ?: Str::upper($account->slug);
        if ($code === '') {
            return null;
        }

        $conflict = Discount::withTrashed()
            ->whereRaw('UPPER(code) = ?', [$code])
            ->where(function ($q) use ($user) {
                $q->whereNull('owner_user_id')->orWhere('owner_user_id', '!=', $user->id);
            })
            ->exists();

        if ($conflict) {
            $code = Str::upper($account->slug);
            if (
                $code === '' ||
                Discount::withTrashed()
                    ->whereRaw('UPPER(code) = ?', [$code])
                    ->where(function ($q) use ($user) {
                        $q->whereNull('owner_user_id')->orWhere('owner_user_id', '!=', $user->id);
                    })
                    ->exists()
            ) {
                $code = 'AFF'.$user->id.Str::upper(Str::random(4));
            }
        }

        // Commission comes from the affiliate role (1%), not a promo commission field.
        $discountPct = (float) config('affiliate.default_discount_percentage', 5);

        return Discount::create([
            'code' => $code,
            'kind' => Discount::KIND_AFFILIATE,
            'owner_user_id' => $user->id,
            'name' => ($user->name ?: 'Affiliate').' invite',
            'discount_type' => Discount::TYPE_PERCENTAGE,
            'discount_value' => $discountPct,
            'max_discount_amount' => null,
            'min_order_amount' => null,
            'scope' => Discount::SCOPE_CHECKOUT,
            'currency' => 'USD',
            'commission_type' => AffiliateAccount::COMMISSION_PERCENTAGE,
            'commission_value' => null,
            'usage_limit' => null,
            'per_user_limit' => 3,
            'used_count' => 0,
            'stackable' => false,
            'starts_at' => now(),
            'expires_at' => null,
            'status' => Discount::STATUS_ACTIVE,
            'metadata' => ['source' => 'auto_provision'],
            'created_by' => $user->id,
        ]);
    }
}
