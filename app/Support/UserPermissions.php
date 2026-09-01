<?php

namespace App\Support;

class UserPermissions
{
    public const GUARD = 'web';

    public const CUSTOMER_ROLE = 'customer';

    public const MERCHANT_ROLE = 'merchant';

    public const AFFILIATE_ROLE = 'affiliate';

    /** @deprecated Use MERCHANT_ROLE — merchant is the artisan portal role. */
    public const ARTISAN_ROLE = self::MERCHANT_ROLE;

    /**
     * Human-readable labels for starter / known roles.
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::CUSTOMER_ROLE => 'Customer',
            self::MERCHANT_ROLE => 'Artisan',
            self::AFFILIATE_ROLE => 'Affiliate',
        ];
    }

    /**
     * Short descriptions shown in the admin UI.
     *
     * @return array<string, string>
     */
    public static function roleDescriptions(): array
    {
        return [
            self::CUSTOMER_ROLE => 'Standard web shopper — profile, cart, checkout, and designs.',
            self::MERCHANT_ROLE => 'Artisan portal access for products, posts, and orders.',
            self::AFFILIATE_ROLE => 'Affiliate access to share link and earnings APIs.',
        ];
    }

    public static function roleLabel(string $name): string
    {
        return self::roleLabels()[$name] ?? str_replace('_', ' ', ucwords($name, '_'));
    }

    /**
     * Whether the user may use the artisan (merchant) portal.
     */
    public static function canAccessArtisanPortal(?\App\Models\User $user): bool
    {
        if (
            ! $user
            || ! $user->active
            || ! $user->is_artisan
            || ! $user->artisan_approved_at
        ) {
            return false;
        }

        return $user->hasRole(self::MERCHANT_ROLE, self::GUARD);
    }

    /**
     * Keep the legacy is_artisan flag in sync with the merchant role.
     */
    public static function syncArtisanFlag(\App\Models\User $user): void
    {
        $isMerchant = $user->hasRole(self::MERCHANT_ROLE, self::GUARD);

        $user->forceFill([
            'is_artisan' => $isMerchant,
            'artisan_approved_at' => $isMerchant
                ? ($user->artisan_approved_at ?? now())
                : null,
        ])->save();
    }

    /**
     * Grant or revoke the affiliate web role (used when admin activates/suspends an affiliate account).
     */
    public static function syncAffiliateRole(\App\Models\User $user, bool $shouldHaveRole): void
    {
        $role = \Spatie\Permission\Models\Role::findOrCreate(self::AFFILIATE_ROLE, self::GUARD);

        if ($shouldHaveRole) {
            if (! $user->hasRole(self::AFFILIATE_ROLE, self::GUARD)) {
                $user->assignRole($role);
            }

            return;
        }

        if ($user->hasRole(self::AFFILIATE_ROLE, self::GUARD)) {
            $user->removeRole($role);
        }
    }

    /**
     * Whether the user may use affiliate APIs (active affiliate role).
     */
    public static function canAccessAffiliateApis(?\App\Models\User $user): bool
    {
        if (! $user || ! $user->active) {
            return false;
        }

        return $user->hasRole(self::AFFILIATE_ROLE, self::GUARD);
    }

    /**
     * Ensure every user has the baseline customer role.
     */
    public static function assignDefaultCustomerRole(\App\Models\User $user): void
    {
        if ($user->hasRole(self::CUSTOMER_ROLE, self::GUARD)) {
            return;
        }

        $user->assignRole(
            \Spatie\Permission\Models\Role::findOrCreate(self::CUSTOMER_ROLE, self::GUARD)
        );
    }

    /**
     * All user-side permissions grouped by module.
     * Keys are permission names; values are human-readable labels.
     *
     * @return array<string, array<string, string>>
     */
    public static function grouped(): array
    {
        return [
            'Profile' => [
                'profile.view' => 'View own profile',
                'profile.update' => 'Update own profile',
            ],
            'Onboarding' => [
                'onboarding.view' => 'View customer onboarding status and options',
                'onboarding.update' => 'Update onboarding selections and complete',
            ],
            'Products' => [
                'products.view' => 'View own products / designs',
                'products.create' => 'Create products / designs',
                'products.update' => 'Update own products / designs',
                'products.delete' => 'Delete own products / designs',
                'products.publish' => 'Publish products to community',
                'products.unpublish' => 'Unpublish products from community',
            ],
            'AI' => [
                'ai.models.view' => 'View AI generation models',
                'ai.image.generate' => 'Generate AI images',
            ],
            'Tags' => [
                'tags.create' => 'Create tags',
            ],
            'Posts' => [
                'posts.view' => 'View own posts',
                'posts.create' => 'Create posts',
                'posts.update' => 'Update own posts',
            ],
            'Engagements' => [
                'engagements.create' => 'Like, comment, or rate products and posts',
            ],
            'Cart' => [
                'cart.view' => 'View cart',
                'cart.update' => 'Add or remove cart items',
            ],
            'Wishlist' => [
                'wishlist.view' => 'View wishlist',
                'wishlist.update' => 'Add or remove wishlist items',
            ],
            'Checkout' => [
                'checkout.create' => 'Create checkout session and place orders',
                'checkout.view' => 'View checkout session and customer info',
            ],
            'Orders' => [
                'orders.view' => 'View own orders and tracking',
                'orders.review' => 'Approve or reject order submissions',
                'orders.pay' => 'Renew or complete order payment',
            ],
            'Artisan Application' => [
                'artisan_application.view' => 'View artisan application status and draft',
                'artisan_application.update' => 'Update artisan application draft and portfolio',
                'artisan_application.submit' => 'Submit artisan application',
            ],
            'Artisan Portal' => [
                'artisan.access' => 'Access artisan portal APIs',
            ],
            'Artisan Products' => [
                'artisan.products.create' => 'Create artisan products',
                'artisan.products.update' => 'Update artisan products',
                'artisan.products.delete' => 'Delete artisan products',
            ],
            'Artisan Posts' => [
                'artisan.posts.view' => 'View own artisan posts',
                'artisan.posts.create' => 'Create artisan posts',
                'artisan.posts.update' => 'Update artisan posts',
                'artisan.posts.delete' => 'Delete artisan posts',
            ],
            'Artisan Orders' => [
                'artisan.orders.view' => 'View artisan order items and submissions',
                'artisan.orders.update' => 'Update order status and submissions',
            ],
            'Artisan Categories' => [
                'artisan.categories.view' => 'View categories in artisan API',
                'artisan.categories.create' => 'Create categories in artisan API',
                'artisan.categories.update' => 'Update categories in artisan API',
                'artisan.categories.delete' => 'Delete categories in artisan API',
            ],
            'Affiliate' => [
                'affiliate.access' => 'Access affiliate APIs',
                'affiliate.account.view' => 'View own affiliate account and share link',
                'affiliate.earnings.view' => 'View own commissions and balances',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $names = [];

        foreach (self::grouped() as $permissions) {
            foreach (array_keys($permissions) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Customer-facing SPA permissions (excludes artisan portal perms).
     *
     * @return list<string>
     */
    public static function customerPermissions(): array
    {
        return [
            'profile.view',
            'profile.update',
            'onboarding.view',
            'onboarding.update',
            'products.view',
            'products.create',
            'products.update',
            'products.delete',
            'products.publish',
            'products.unpublish',
            'ai.models.view',
            'ai.image.generate',
            'tags.create',
            'posts.view',
            'posts.create',
            'posts.update',
            'engagements.create',
            'cart.view',
            'cart.update',
            'wishlist.view',
            'wishlist.update',
            'checkout.create',
            'checkout.view',
            'orders.view',
            'orders.review',
            'orders.pay',
        ];
    }

    /**
     * Default permission sets for starter web roles.
     *
     * @return array<string, list<string>>
     */
    public static function starterRolePermissions(): array
    {
        return [
            self::CUSTOMER_ROLE => array_merge(self::customerPermissions(), [
                'artisan_application.view',
                'artisan_application.update',
                'artisan_application.submit',
            ]),
            self::MERCHANT_ROLE => [
                'artisan.access',
                'artisan.products.create',
                'artisan.products.update',
                'artisan.products.delete',
                'artisan.posts.view',
                'artisan.posts.create',
                'artisan.posts.update',
                'artisan.posts.delete',
                'artisan.orders.view',
                'artisan.orders.update',
                'artisan.categories.view',
                'artisan.categories.create',
                'artisan.categories.update',
                'artisan.categories.delete',
            ],
            self::AFFILIATE_ROLE => [
                'affiliate.access',
                'affiliate.account.view',
                'affiliate.earnings.view',
            ],
        ];
    }
}
