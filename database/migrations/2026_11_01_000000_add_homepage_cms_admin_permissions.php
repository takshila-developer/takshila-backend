<?php

use App\Support\AdminPermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['cms.view', 'cms.update'] as $permission) {
            Permission::findOrCreate($permission, AdminPermissions::GUARD);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep permission records: roles may have been assigned these permissions.
    }
};

