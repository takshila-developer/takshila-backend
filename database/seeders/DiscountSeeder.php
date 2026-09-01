<?php

namespace Database\Seeders;

use App\Models\AffiliateAccount;
use App\Models\Discount;
use App\Models\User;
use App\Support\UserPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DiscountSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->first()
            ?? User::query()->orderBy('id')->first();

        if (! $admin) {
            $this->command?->warn('DiscountSeeder skipped: no users found. Run AdminSeeder first.');

            return;
        }

        $affiliateUser = User::query()->firstOrCreate(
            ['email' => 'affiliate@example.com'],
            [
                'name' => 'John Affiliate',
                'username' => User::generateUsername('John Affiliate'),
                'password' => Hash::make('password'),
                'active' => true,
                'email_verified_at' => now(),
            ]
        );

        UserPermissions::assignDefaultCustomerRole($affiliateUser);

        $affiliateAccount = AffiliateAccount::query()->updateOrCreate(
            ['user_id' => $affiliateUser->id],
            [
                'slug' => 'john123',
                'status' => AffiliateAccount::STATUS_ACTIVE,
                'default_commission_type' => AffiliateAccount::COMMISSION_PERCENTAGE,
                'default_commission_value' => 5,
                'payout_method' => AffiliateAccount::PAYOUT_MANUAL,
                'payout_details' => ['notes' => 'Demo affiliate account'],
                'balance_pending' => 0,
                'balance_available' => 0,
                'balance_paid' => 0,
                'lifetime_sales' => 0,
            ]
        );

        UserPermissions::syncAffiliateRole(
            $affiliateUser,
            $affiliateAccount->status === AffiliateAccount::STATUS_ACTIVE
        );

        $discounts = [
            [
                'code' => 'WELCOME10',
                'kind' => Discount::KIND_PROMO,
                'owner_user_id' => null,
                'name' => 'Welcome 10% Off',
                'discount_type' => Discount::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'max_discount_amount' => 50,
                'min_order_amount' => 100,
                'scope' => Discount::SCOPE_CHECKOUT,
                'currency' => 'USD',
                'commission_type' => null,
                'commission_value' => null,
                'usage_limit' => 1000,
                'per_user_limit' => 1,
                'stackable' => false,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(3),
                'status' => Discount::STATUS_ACTIVE,
            ],
            [
                'code' => 'FLAT25',
                'kind' => Discount::KIND_PROMO,
                'owner_user_id' => null,
                'name' => '$25 Off Orders',
                'discount_type' => Discount::TYPE_FIXED_AMOUNT,
                'discount_value' => 25,
                'max_discount_amount' => null,
                'min_order_amount' => 150,
                'scope' => Discount::SCOPE_CHECKOUT,
                'currency' => 'USD',
                'commission_type' => null,
                'commission_value' => null,
                'usage_limit' => 500,
                'per_user_limit' => 2,
                'stackable' => false,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(2),
                'status' => Discount::STATUS_ACTIVE,
            ],
            [
                'code' => 'FREESHIP',
                'kind' => Discount::KIND_PROMO,
                'owner_user_id' => null,
                'name' => 'Free Shipping Promo',
                'discount_type' => Discount::TYPE_FREE_SHIPPING,
                'discount_value' => 0,
                'max_discount_amount' => null,
                'min_order_amount' => 75,
                'scope' => Discount::SCOPE_CHECKOUT,
                'currency' => 'USD',
                'commission_type' => null,
                'commission_value' => null,
                'usage_limit' => null,
                'per_user_limit' => 5,
                'stackable' => true,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonth(),
                'status' => Discount::STATUS_ACTIVE,
            ],
            [
                'code' => 'SIGNUP15',
                'kind' => Discount::KIND_PROMO,
                'owner_user_id' => null,
                'name' => 'Signup Welcome 15%',
                'discount_type' => Discount::TYPE_PERCENTAGE,
                'discount_value' => 15,
                'max_discount_amount' => 75,
                'min_order_amount' => null,
                'scope' => Discount::SCOPE_SIGNUP,
                'currency' => 'USD',
                'commission_type' => null,
                'commission_value' => null,
                'usage_limit' => null,
                'per_user_limit' => 1,
                'stackable' => false,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addYear(),
                'status' => Discount::STATUS_ACTIVE,
            ],
            [
                'code' => 'PAUSED20',
                'kind' => Discount::KIND_PROMO,
                'owner_user_id' => null,
                'name' => 'Paused Promo (demo)',
                'discount_type' => Discount::TYPE_PERCENTAGE,
                'discount_value' => 20,
                'max_discount_amount' => null,
                'min_order_amount' => 50,
                'scope' => Discount::SCOPE_BOTH,
                'currency' => 'USD',
                'commission_type' => null,
                'commission_value' => null,
                'usage_limit' => 100,
                'per_user_limit' => 1,
                'stackable' => false,
                'starts_at' => now()->subMonth(),
                'expires_at' => now()->addMonths(6),
                'status' => Discount::STATUS_PAUSED,
            ],
            [
                'code' => 'JOHN10',
                'kind' => Discount::KIND_AFFILIATE,
                'owner_user_id' => $affiliateUser->id,
                'name' => 'John Affiliate 10%',
                'discount_type' => Discount::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'max_discount_amount' => 100,
                'min_order_amount' => 50,
                'scope' => Discount::SCOPE_CHECKOUT,
                'currency' => 'USD',
                'commission_type' => 'percentage',
                'commission_value' => 5,
                'usage_limit' => null,
                'per_user_limit' => 3,
                'stackable' => false,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addYear(),
                'status' => Discount::STATUS_ACTIVE,
            ],
            [
                'code' => 'JOHNFLAT',
                'kind' => Discount::KIND_AFFILIATE,
                'owner_user_id' => $affiliateUser->id,
                'name' => 'John Affiliate $15 Off',
                'discount_type' => Discount::TYPE_FIXED_AMOUNT,
                'discount_value' => 15,
                'max_discount_amount' => null,
                'min_order_amount' => 100,
                'scope' => Discount::SCOPE_BOTH,
                'currency' => 'USD',
                'commission_type' => 'fixed_amount',
                'commission_value' => 8,
                'usage_limit' => 200,
                'per_user_limit' => 1,
                'stackable' => false,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(6),
                'status' => Discount::STATUS_ACTIVE,
            ],
        ];

        foreach ($discounts as $discount) {
            Discount::withTrashed()->updateOrCreate(
                ['code' => $discount['code']],
                array_merge($discount, [
                    'created_by' => $admin->id,
                    'used_count' => 0,
                    'deleted_at' => null,
                ])
            );
        }

        $this->command?->info('Seeded '.count($discounts).' dummy discounts + affiliate account john123 (affiliate@example.com / password).');
    }
}
