<?php

use App\Models\AffiliateAccount;
use App\Models\Discount;
use App\Models\User;
use App\Support\UserPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Undo every-user affiliate provisioning:
     * - remove auto "invite 10%" affiliate codes
     * - delete auto affiliate accounts (keep real ones)
     * - strip affiliate role except for remaining active accounts
     */
    public function up(): void
    {
        // Auto-provisioned personal codes from AffiliateProvisioningService.
        Discount::withTrashed()
            ->where('kind', Discount::KIND_AFFILIATE)
            ->where('name', 'like', '% invite 10%')
            ->forceDelete();

        $keepUserIds = Discount::query()
            ->where('kind', Discount::KIND_AFFILIATE)
            ->whereNotNull('owner_user_id')
            ->pluck('owner_user_id')
            ->merge(
                AffiliateAccount::query()
                    ->whereHas('commissions')
                    ->pluck('user_id')
            )
            ->merge(
                User::query()
                    ->whereIn('email', [
                        'affiliate@example.com',
                        'test@example.com',
                    ])
                    ->pluck('id')
            )
            ->unique()
            ->filter()
            ->values()
            ->all();

        AffiliateAccount::query()
            ->when($keepUserIds !== [], fn ($q) => $q->whereNotIn('user_id', $keepUserIds))
            ->when($keepUserIds === [], fn ($q) => $q)
            ->delete();

        // If keep list had users without an account somehow, leave as-is.
        // Remove affiliate role from everyone, then restore for remaining active accounts.
        $affiliateRole = Role::findOrCreate(UserPermissions::AFFILIATE_ROLE, UserPermissions::GUARD);
        $pivot = config('permission.table_names.model_has_roles');
        $roleKey = config('permission.column_names.role_pivot_key') ?: 'role_id';

        DB::table($pivot)
            ->where($roleKey, $affiliateRole->id)
            ->whereIn('model_type', [User::class, 'user', 'App\\Models\\User'])
            ->delete();

        AffiliateAccount::query()
            ->where('status', AffiliateAccount::STATUS_ACTIVE)
            ->with('user')
            ->orderBy('id')
            ->chunkById(100, function ($accounts) {
                foreach ($accounts as $account) {
                    if ($account->user) {
                        UserPermissions::syncAffiliateRole($account->user, true);
                    }
                }
            });
    }

    public function down(): void
    {
        // Irreversible data cleanup — do not recreate every-user affiliates.
    }
};
