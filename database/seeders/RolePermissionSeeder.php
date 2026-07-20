<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminPermissions;
use App\Support\UserPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->seedAdminPermissions();
        $this->seedUserPermissions();
    }

    private function seedAdminPermissions(): void
    {
        $guard = AdminPermissions::GUARD;
        $permissionNames = AdminPermissions::all();

        foreach ($permissionNames as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        // Remove obsolete permissions that are no longer part of the catalog.
        Permission::query()
            ->where('guard_name', $guard)
            ->whereNotIn('name', $permissionNames)
            ->delete();

        foreach (AdminPermissions::starterRolePermissions() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, $guard);
            $role->syncPermissions($permissions);
        }

        // Ensure super_admin always exists and always has every permission.
        $superAdminRole = Role::findOrCreate(AdminPermissions::SUPER_ADMIN_ROLE, $guard);
        $superAdminRole->syncPermissions($permissionNames);

        $admin = User::query()->where('email', 'admin@example.com')->first();

        if ($admin && ! $admin->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, $guard)) {
            $admin->assignRole($superAdminRole);
        }
    }

    private function seedUserPermissions(): void
    {
        $guard = UserPermissions::GUARD;
        $permissionNames = UserPermissions::all();

        foreach ($permissionNames as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        Permission::query()
            ->where('guard_name', $guard)
            ->whereNotIn('name', $permissionNames)
            ->delete();

        foreach (UserPermissions::starterRolePermissions() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, $guard);
            $role->syncPermissions($permissions);
        }
    }
}
