<?php

namespace App\Models;

use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\CustomVerifyEmailNotification;
use App\Notifications\CustomResetPasswordNotification;
use App\Services\ImageUrlService;
use App\Support\AdminPermissions;
use App\Support\UserPermissions;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, MustVerifyEmailTrait, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'referral_code',
        'email',
        'password',
        'google_id',
        'avatar',
        'facebook_id',
        'email_verified_at',
        'active',
        'dob',
        'phone',
        'school',
        'location',
        'pronounce',
        'banner',
        'bio',
        'intro_video',
        'social_links',
        'is_onboarded',
        'onboarding_completed_at',
        'is_artisan',
        'artisan_approved_at',
        'last_feed_position',
        'referred_by_user_id',
        'referral_attributed_at',
        'signup_discount_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verify_reminder_1_sent_at' => 'datetime',
            'email_verify_reminder_3_sent_at' => 'datetime',
            'email_verify_reminder_7_sent_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
            'dob' => 'date',
            'social_links' => 'array',
            'is_onboarded' => 'boolean',
            'onboarding_completed_at' => 'datetime',
            'is_artisan' => 'boolean',
            'artisan_approved_at' => 'datetime',
            'referral_attributed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'privacy_opted_out_at' => 'datetime',
            'marketing_consent' => 'boolean',
            'marketing_consent_at' => 'datetime',
        ];
    }

    /**
     * Full user payload for auth responses (login, register, OAuth) and profile reads.
     * Resolves avatar, banner, and intro_video paths to public URLs.
     */
    public function toApiAuthPayload(): array
    {
        $imageUrlService = app(ImageUrlService::class);
        $this->loadMissing('roles');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'referral_code' => $this->referral_code,
            'share_promo_code' => $this->primarySharePromoCode(),
            'email' => $this->email,
            'phone' => $this->phone,
            'dob' => $this->dob ? $this->dob->format('Y-m-d') : null,
            'school' => $this->school,
            'location' => $this->location,
            'pronounce' => $this->pronounce,
            'avatar' => $this->avatar ? $imageUrlService->getImageUrl($this->avatar) : null,
            'banner' => $this->banner ? $imageUrlService->getImageUrl($this->banner) : null,
            'bio' => $this->bio,
            'intro_video' => $this->intro_video ? $imageUrlService->getImageUrl($this->intro_video) : null,
            'social_links' => $this->social_links,
            'is_onboarded' => !config('onboarding.enabled') || (bool) $this->is_onboarded,
            'onboarding_completed_at' => $this->onboarding_completed_at,
            'is_artisan' => (bool) $this->is_artisan,
            'artisan_approved_at' => $this->artisan_approved_at,
            'last_feed_position' => $this->last_feed_position,
            'active' => (bool) $this->active,
            'email_verified_at' => $this->email_verified_at,
            'can_create_design' => $this->canCreateStudioDesign(),
            'has_created_design' => $this->hasCreatedStudioDesign(),
            'has_google' => !empty($this->google_id),
            'has_facebook' => !empty($this->facebook_id),
            'roles' => $this->roles
                ->where('guard_name', UserPermissions::GUARD)
                ->pluck('name')
                ->values()
                ->all(),
            'permissions' => $this->getAllPermissions()
                ->where('guard_name', UserPermissions::GUARD)
                ->pluck('name')
                ->values()
                ->all(),
            'is_super_admin' => $this->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD),
            'is_internal' => $this->isInternalForAnalytics(),
            'marketing_opt_in' => $this->isSubscribedToNewsletter(),
            'terms_accepted' => $this->hasAcceptedCurrentTerms(),
            'privacy_opt_out' => $this->privacy_opted_out_at !== null,
            // null until they've been asked; their answer otherwise.
            'marketing_consent' => $this->marketing_consent,
            'created_at' => $this->created_at,
        ];
    }

    /**
     * Staff and test accounts, excluded from analytics dashboards (Amplitude is_internal).
     */
    public function isInternalForAnalytics(): bool
    {
        if (self::isStaffEmail($this->email)) {
            return true;
        }

        $this->loadMissing('roles');

        return $this->roles->contains(fn ($role) => $role->guard_name === AdminPermissions::GUARD);
    }

    /** anyone@takshila.co: no events about them are sent to Amplitude, GA4 or the hub. */
    public static function isStaffEmail(?string $email): bool
    {
        $domain = strtolower((string) substr(strrchr(trim((string) $email), '@') ?: '', 1));

        return $domain !== '' && in_array($domain, config('amplitude.internal_email_domains', []), true);
    }

    /** An active newsletter subscription (Amplitude marketing_opt_in). */
    public function isSubscribedToNewsletter(): bool
    {
        return NewsletterSubscription::query()->where('user_id', $this->id)->exists();
    }

    public function hasAcceptedCurrentTerms(): bool
    {
        return $this->terms_accepted_at !== null && $this->terms_version === (string) config('legal.terms_version');
    }

    /** Records the "I agree to the Terms of Service" checkbox (TAK-158). Not mass assignable on purpose. */
    public function acceptCurrentTerms(): void
    {
        $this->forceFill([
            'terms_accepted_at' => now(),
            'terms_version' => (string) config('legal.terms_version'),
        ])->save();
    }

    /** "Opt out of sale/sharing and targeted advertising", kept from the first opt-out. Not mass assignable on purpose. */
    public function setPrivacyOptOut(bool $optedOut): void
    {
        if ($optedOut === ($this->privacy_opted_out_at !== null)) {
            return;
        }

        $this->forceFill(['privacy_opted_out_at' => $optedOut ? now() : null])->save();
    }

    /**
     * "Send me design ideas and offers": yes or no, when and where. Returns whether the answer
     * changed. Not mass assignable on purpose.
     */
    public function recordMarketingConsent(bool $consent, string $source): bool
    {
        if ($this->marketing_consent === $consent) {
            return false;
        }

        $this->forceFill([
            'marketing_consent' => $consent,
            'marketing_consent_at' => now(),
            'marketing_consent_source' => $source,
        ])->save();

        return true;
    }

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new CustomVerifyEmailNotification);
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPasswordNotification($token));
    }

    public function authRefreshTokens()
    {
        return $this->hasMany(AuthRefreshToken::class);
    }

    /**
     * Get the customer info for the user.
     */
    public function customerInfos()
    {
        return $this->hasMany(\App\Models\CustomerInfo::class);
    }

    public function artisanApplications()
    {
        return $this->hasMany(ArtisanApplication::class);
    }

    /**
     * Get the default customer info for the user.
     */
    public function defaultCustomerInfo()
    {
        return $this->hasOne(\App\Models\CustomerInfo::class)->where('is_default', true);
    }

    /**
     * Get the orders for the user.
     */
    public function orders()
    {
        return $this->hasMany(\App\Models\Order::class);
    }

    public function newsletterSubscription()
    {
        return $this->hasOne(NewsletterSubscription::class)->withTrashed();
    }

    /**
     * Get the products created by the user.
     */
    public function products()
    {
        return $this->hasMany(\App\Models\Product::class);
    }

    public function studioDesigns()
    {
        return $this->products()->where('fabrication_type', Product::FABRICATION_CO_FABRICATED);
    }

    public function hasStartedStudioDesign(): bool
    {
        return $this->studioDesigns()->exists();
    }

    public function hasCreatedStudioDesign(): bool
    {
        return $this->studioDesigns()
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->exists();
    }

    public function canCreateStudioDesign(): bool
    {
        return $this->email_verified_at !== null || !$this->hasStartedStudioDesign();
    }

    /**
     * Get the reviews (ratings) written by the user.
     */
    public function reviews()
    {
        return $this->hasMany(\App\Models\Engagement::class)->where('type', 'rating');
    }

    /**
     * Get the likes given by the user.
     */
    public function likes()
    {
        return $this->hasMany(\App\Models\Engagement::class)->where('type', 'like');
    }

    /**
     * Get all engagements (likes, comments, ratings) by the user.
     */
    public function engagements()
    {
        return $this->hasMany(\App\Models\Engagement::class);
    }

    /**
     * Get comments written by the user.
     */
    public function comments()
    {
        return $this->hasMany(\App\Models\Engagement::class)->where('type', 'comment');
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (filled($user->referral_code)) {
                $user->referral_code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $user->referral_code) ?? '');
            }

            if (blank($user->referral_code)) {
                $user->referral_code = static::generateReferralCode($user->username ?: $user->name);
            }
        });

        static::created(function (User $user) {
            app(\App\Services\AffiliateSignupService::class)->ensureForUserQuietly($user);
        });
    }

    /**
     * Unique invite code every customer can share. Stable even if username changes.
     */
    public static function generateReferralCode(?string $seed = null): string
    {
        $base = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) \Illuminate\Support\Str::slug((string) $seed, '')) ?? '');

        if (strlen($base) < 4) {
            $base = 'TK'.strtoupper(\Illuminate\Support\Str::random(6));
        }

        $base = substr($base, 0, 12);
        $code = $base;
        $attempts = 0;

        while (self::where('referral_code', $code)->exists()) {
            $attempts++;
            $code = substr($base, 0, 8).strtoupper(\Illuminate\Support\Str::random(4));

            if ($attempts > 50) {
                $code = 'TK'.strtoupper(\Illuminate\Support\Str::random(8));
                break;
            }
        }

        return $code;
    }

    /**
     * Find a user by email, or by username when the value is not an email.
     */
    public static function findByEmailOrUsername(string $identifier): ?self
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        if (str_contains($identifier, '@')) {
            return static::where('email', $identifier)->first();
        }

        return static::whereRaw('LOWER(username) = ?', [mb_strtolower($identifier)])->first();
    }

    /**
     * Generate a unique username from a name
     *
     * @param string $name
     * @return string
     */
    public static function generateUsername($name)
    {
        // Create base username from name (slug format)
        $baseUsername = \Illuminate\Support\Str::slug($name);

        // If name is empty or slug is empty, use 'user' as base
        if (empty($baseUsername)) {
            $baseUsername = 'user';
        }

        // Check if username exists, if so, append random string
        $username = $baseUsername;
        $counter = 0;

        while (self::where('username', $username)->exists()) {
            $counter++;
            // Try with random string first
            if ($counter === 1) {
                $username = $baseUsername . '_' . \Illuminate\Support\Str::random(5);
            } else {
                // If still exists, try with counter
                $username = $baseUsername . '_' . $counter;
            }

            // Safety check to prevent infinite loop
            if ($counter > 100) {
                $username = $baseUsername . '_' . time() . '_' . \Illuminate\Support\Str::random(5);
                break;
            }
        }

        return $username;
    }

    /**
     * Suggest unused usernames based on a desired handle.
     *
     * @return list<string>
     */
    public static function suggestAvailableUsernames(string $desired, int $limit = 3, ?string $name = null): array
    {
        $bases = [];
        $slugDesired = \Illuminate\Support\Str::slug($desired, '_');
        if ($slugDesired !== '') {
            $bases[] = $slugDesired;
        }

        $slugName = \Illuminate\Support\Str::slug((string) $name, '_');
        if ($slugName !== '' && $slugName !== $slugDesired) {
            $bases[] = $slugName;
        }

        if ($bases === []) {
            $bases[] = 'user';
        }

        $taken = [mb_strtolower(trim($desired))];
        $suggestions = [];
        $attempts = 0;

        while (count($suggestions) < $limit && $attempts < 40) {
            $attempts++;
            $base = $bases[($attempts - 1) % count($bases)];
            $suffix = match ($attempts % 4) {
                1 => (string) random_int(10, 99),
                2 => '_'.strtolower(\Illuminate\Support\Str::random(3)),
                3 => (string) random_int(100, 999),
                default => '_'.(string) random_int(10, 99),
            };

            $candidate = $base.$suffix;
            $key = mb_strtolower($candidate);

            if (in_array($key, $taken, true)) {
                continue;
            }

            if (self::query()->whereRaw('LOWER(username) = ?', [$key])->exists()) {
                $taken[] = $key;
                continue;
            }

            $taken[] = $key;
            $suggestions[] = $candidate;
        }

        return $suggestions;
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'user_tags')
            ->withPivot(['weight', 'last_interaction_at'])
            ->withTimestamps();
    }

    /**
     * Get the onboarding selections for the user.
     */
    public function onboardingSelections()
    {
        return $this->hasMany(OnboardingSelection::class);
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    public function affiliateAccount()
    {
        return $this->hasOne(AffiliateAccount::class);
    }

    /**
     * Active affiliate promo code for product share links (?ref=CODE).
     * Prefers an active affiliate-kind discount; falls back to null (caller may use referral_code).
     */
    public function primarySharePromoCode(): ?string
    {
        $account = $this->affiliateAccount;
        if (! $account || $account->status !== AffiliateAccount::STATUS_ACTIVE) {
            return null;
        }

        $code = Discount::query()
            ->where('owner_user_id', $this->id)
            ->where('kind', Discount::KIND_AFFILIATE)
            ->where('status', Discount::STATUS_ACTIVE)
            ->orderBy('id')
            ->value('code');

        return $code ? strtoupper((string) $code) : null;
    }

    public function ownedDiscounts()
    {
        return $this->hasMany(Discount::class, 'owner_user_id');
    }

    public function createdDiscounts()
    {
        return $this->hasMany(Discount::class, 'created_by');
    }

    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by_user_id');
    }

    public function signupDiscount()
    {
        return $this->belongsTo(Discount::class, 'signup_discount_id');
    }

    public function discountRedemptions()
    {
        return $this->hasMany(DiscountRedemption::class);
    }

    public function affiliateCommissions()
    {
        return $this->hasMany(AffiliateCommission::class, 'affiliate_user_id');
    }

    public function affiliateAttributedOrders()
    {
        return $this->hasMany(Order::class, 'affiliate_user_id');
    }
}
