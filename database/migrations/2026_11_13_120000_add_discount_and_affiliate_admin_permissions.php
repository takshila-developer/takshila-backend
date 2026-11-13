<?php

use App\Support\AdminPermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $guard = AdminPermissions::GUARD;
        $permissionNames = AdminPermissions::all();

        foreach ($permissionNames as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        $superAdmin = Role::findOrCreate(AdminPermissions::SUPER_ADMIN_ROLE, $guard);
        $superAdmin->syncPermissions($permissionNames);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep permission records: roles may already be assigned these permissions.
    }
};
