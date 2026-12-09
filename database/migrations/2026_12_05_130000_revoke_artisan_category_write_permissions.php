<?php

use App\Support\UserPermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Categories are the shared storefront taxonomy: artisans keep read access, only the admin portal changes them.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const CATEGORY_WRITE_PERMISSIONS = [
        'artisan.categories.create',
        'artisan.categories.update',
        'artisan.categories.delete',
    ];

    public function up(): void
    {
        $role = Role::query()
            ->where('name', UserPermissions::MERCHANT_ROLE)
            ->where('guard_name', UserPermissions::GUARD)
            ->first();

        if ($role) {
            $granted = $role->permissions()->whereIn('name', self::CATEGORY_WRITE_PERMISSIONS)->get();
            if ($granted->isNotEmpty()) {
                $role->revokePermissionTo($granted);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = Role::query()
            ->where('name', UserPermissions::MERCHANT_ROLE)
            ->where('guard_name', UserPermissions::GUARD)
            ->first();

        $role?->givePermissionTo(self::CATEGORY_WRITE_PERMISSIONS);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
