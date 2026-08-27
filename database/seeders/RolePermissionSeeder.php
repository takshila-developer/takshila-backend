<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminPermissions;
use App\Support\UserPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Legacy role names → current names (same guard).
     *
     * @var array<string, array<string, string>>
     */
    private const ROLE_RENAMES = [
        'admin' => [
            'super_admin' => 'superadmin',
            'operations' => 'order_manager',
            'content' => 'content_editor',
            'support' => 'support_agent',
        ],
        'web' => [
            'artisan' => 'merchant',
        ],
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->migrateLegacyRoleNames();
        $this->seedAdminPermissions();
        $this->seedUserPermissions();
        $this->removeObsoleteStarterRoles();
    }

    private function migrateLegacyRoleNames(): void
    {
        foreach (self::ROLE_RENAMES as $guard => $map) {
            foreach ($map as $from => $to) {
                $this->renameOrMergeRole($from, $to, $guard);
            }
        }
    }

    private function renameOrMergeRole(string $from, string $to, string $guard): void
    {
        $old = Role::query()->where('name', $from)->where('guard_name', $guard)->first();

        if (! $old) {
            return;
        }

        $existing = Role::query()->where('name', $to)->where('guard_name', $guard)->first();

        if (! $existing) {
            $old->name = $to;
            $old->save();

            return;
        }

        if ($old->id === $existing->id) {
            return;
        }

        // Move model assignments from legacy role onto the target role, then drop legacy.
        $pivot = config('permission.table_names.model_has_roles');
        $roleKey = config('permission.column_names.role_pivot_key') ?: 'role_id';

        $rows = DB::table($pivot)->where($roleKey, $old->id)->get();

        foreach ($rows as $row) {
            $already = DB::table($pivot)
                ->where($roleKey, $existing->id)
                ->where('model_type', $row->model_type)
                ->where('model_id', $row->model_id)
                ->exists();

            if ($already) {
                DB::table($pivot)
                    ->where($roleKey, $old->id)
                    ->where('model_type', $row->model_type)
                    ->where('model_id', $row->model_id)
                    ->delete();
            } else {
                DB::table($pivot)
                    ->where($roleKey, $old->id)
                    ->where('model_type', $row->model_type)
                    ->where('model_id', $row->model_id)
                    ->update([$roleKey => $existing->id]);
            }
        }

        $old->delete();
    }

    private function seedAdminPermissions(): void
    {
        $guard = AdminPermissions::GUARD;
        $permissionNames = AdminPermissions::all();

        foreach ($permissionNames as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        Permission::query()
            ->where('guard_name', $guard)
            ->whereNotIn('name', $permissionNames)
            ->delete();

        foreach (AdminPermissions::starterRolePermissions() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, $guard);
            $role->syncPermissions($permissions);
        }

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
            $role = Role::firstOrCreate(
                [
                    'name' => $roleName,
                    'guard_name' => $guard,
                ],
                [
                    'affiliate_bonus_percentage' => $roleName === UserPermissions::AFFILIATE_ROLE ? 1 : 0,
                ]
            );
            $role->syncPermissions($permissions);
        }

        $this->backfillCustomerRole();
    }

    /**
     * Ensure every user has the baseline customer web role.
     */
    private function backfillCustomerRole(): void
    {
        $customerRole = Role::findOrCreate(UserPermissions::CUSTOMER_ROLE, UserPermissions::GUARD);

        User::query()
            ->whereDoesntHave('roles', function ($query) {
                $query
                    ->where('guard_name', UserPermissions::GUARD)
                    ->where('name', UserPermissions::CUSTOMER_ROLE);
            })
            ->orderBy('id')
            ->chunkById(200, function ($users) use ($customerRole) {
                foreach ($users as $user) {
                    $user->assignRole($customerRole);
                }
            });
    }

    /**
     * Drop only known obsolete starter roles (not custom roles).
     */
    private function removeObsoleteStarterRoles(): void
    {
        $obsolete = [
            'admin' => ['super_admin', 'operations', 'content', 'support'],
            'web' => ['artisan'],
        ];

        foreach ($obsolete as $guard => $names) {
            Role::query()
                ->where('guard_name', $guard)
                ->whereIn('name', $names)
                ->whereDoesntHave('users')
                ->delete();
        }
    }
}
