<?php

namespace App\Support;

use App\Models\User;

class AdminPermissions
{
    public const GUARD = 'admin';

    public const SUPER_ADMIN_ROLE = 'super_admin';

    /**
     * All admin permissions grouped by module.
     * Keys are permission names; values are human-readable labels.
     *
     * @return array<string, array<string, string>>
     */
    public static function grouped(): array
    {
        return [
            'Dashboard' => [
                'dashboard.view' => 'View dashboard',
            ],
            'Users' => [
                'users.view' => 'View users',
                'users.create' => 'Create users',
                'users.update' => 'Update users',
                'users.delete' => 'Delete users',
            ],
            'Products' => [
                'products.view' => 'View products',
                'products.create' => 'Create products',
                'products.update' => 'Update products',
                'products.delete' => 'Delete products',
            ],
            'Categories' => [
                'categories.view' => 'View categories',
                'categories.create' => 'Create categories',
                'categories.update' => 'Update categories',
                'categories.delete' => 'Delete categories',
            ],
            'Orders' => [
                'orders.view' => 'View orders',
                'orders.update' => 'Update orders (status & submissions)',
                'orders.delete' => 'Delete orders',
            ],
            'Artisan Applications' => [
                'artisan_applications.view' => 'View artisan applications',
                'artisan_applications.update' => 'Review / approve / reject applications',
            ],
            'Blogs' => [
                'blogs.view' => 'View blogs',
                'blogs.create' => 'Create blogs',
                'blogs.update' => 'Update blogs',
                'blogs.delete' => 'Delete blogs',
            ],
            'API Logs' => [
                'api_logs.view' => 'View API logs',
            ],
            'API Usage' => [
                'api_usages.view' => 'View API usage',
            ],
            'Jewelry Settings' => [
                'jewelry_settings.view' => 'View jewelry settings',
                'jewelry_settings.update' => 'Update jewelry settings',
            ],
            'Integrations' => [
                'integrations.view' => 'View integrations',
                'integrations.create' => 'Create integration accounts / models / merchants',
                'integrations.update' => 'Update integrations',
            ],
            'Image Prompt Settings' => [
                'settings.view' => 'View image prompt settings',
                'settings.update' => 'Update image prompt settings',
            ],
            'Admins' => [
                'admins.view' => 'View admin accounts',
                'admins.create' => 'Create admin accounts',
                'admins.update' => 'Update admin accounts & assign roles',
            ],
            'Roles & Permissions' => [
                'roles.view' => 'View roles',
                'roles.create' => 'Create roles',
                'roles.update' => 'Update roles & assign permissions',
                'roles.delete' => 'Delete roles',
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
     * Default permission sets for starter roles.
     *
     * @return array<string, list<string>>
     */
    public static function starterRolePermissions(): array
    {
        return [
            self::SUPER_ADMIN_ROLE => self::all(),
            'operations' => [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'products.view',
                'products.create',
                'products.update',
                'products.delete',
                'categories.view',
                'categories.create',
                'categories.update',
                'categories.delete',
                'orders.view',
                'orders.update',
                'orders.delete',
                'artisan_applications.view',
                'artisan_applications.update',
            ],
            'content' => [
                'dashboard.view',
                'blogs.view',
                'blogs.create',
                'blogs.update',
                'blogs.delete',
            ],
            'support' => [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'orders.view',
                'orders.update',
                'artisan_applications.view',
                'artisan_applications.update',
            ],
        ];
    }

    /**
     * Staff roles that grant access to the admin portal.
     *
     * @return list<string>
     */
    public static function staffRoles(): array
    {
        return array_keys(self::starterRolePermissions());
    }

    /**
     * Whether the user may sign into the admin portal.
     * Any role on the admin guard qualifies; route permissions then control access.
     */
    public static function canAccessPortal(?User $user): bool
    {
        if (! $user || ! $user->active) {
            return false;
        }

        if ($user->hasRole(self::SUPER_ADMIN_ROLE, self::GUARD)) {
            return true;
        }

        return $user->roles()
            ->where('guard_name', self::GUARD)
            ->exists();
    }
}
