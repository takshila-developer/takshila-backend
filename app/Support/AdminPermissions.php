<?php

namespace App\Support;

use App\Models\User;

class AdminPermissions
{
    public const GUARD = 'admin';

    public const SUPER_ADMIN_ROLE = 'superadmin';

    /**
     * Human-readable labels for starter / known roles.
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::SUPER_ADMIN_ROLE => 'Super Admin',
            'admin' => 'Admin',
            'order_manager' => 'Order Manager',
            'content_editor' => 'Content Editor',
            'blog_editor' => 'Blog Editor',
            'support_agent' => 'Support Agent',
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
            self::SUPER_ADMIN_ROLE => 'Full access to every portal module. Cannot be renamed or deleted.',
            'admin' => 'Full staff access for day-to-day portal management.',
            'order_manager' => 'Manage orders, products, and related catalog views.',
            'content_editor' => 'Manage blogs and careers content.',
            'blog_editor' => 'Manage blogs only (including SEO meta fields).',
            'support_agent' => 'Help users, review orders, and handle artisan applications.',
        ];
    }

    public static function roleLabel(string $name): string
    {
        return self::roleLabels()[$name] ?? str_replace('_', ' ', ucwords($name, '_'));
    }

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
            'Tags' => [
                'tags.view' => 'View platform tags',
                'tags.create' => 'Create platform tags',
                'tags.update' => 'Update platform tags',
                'tags.delete' => 'Delete platform tags',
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
            'Discounts' => [
                'discounts.view' => 'View promo and affiliate discount codes',
                'discounts.create' => 'Create discount codes',
                'discounts.update' => 'Update discount codes',
                'discounts.delete' => 'Delete / archive discount codes',
            ],
            'Affiliates' => [
                'affiliates.view' => 'View affiliate accounts',
                'affiliates.create' => 'Create affiliate accounts',
                'affiliates.update' => 'Update affiliate accounts (status, slug, payout)',
                'affiliates.delete' => 'Delete affiliate accounts',
                'affiliates.commissions.view' => 'View affiliate commissions',
                'affiliates.commissions.update' => 'Approve / mark commissions paid',
            ],
            'Careers' => [
                'careers.view' => 'View job postings',
                'careers.create' => 'Create job postings',
                'careers.update' => 'Update job postings',
                'careers.delete' => 'Delete job postings',
                'careers.applications.view' => 'View job applications',
                'careers.applications.update' => 'Review / update job applications',
            ],
            'API Logs' => [
                'api_logs.view' => 'View API logs',
            ],
            'API Usage' => [
                'api_usages.view' => 'View API usage',
            ],
            'Pricing Settings' => [
                'jewelry_settings.view' => 'View pricing settings',
                'jewelry_settings.update' => 'Update pricing settings',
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
            'Homepage CMS' => [
                'cms.view' => 'View homepage CMS content',
                'cms.update' => 'Update homepage CMS content (text, links, images)',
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
            'admin' => self::all(),
            'order_manager' => [
                'dashboard.view',
                'products.view',
                'products.update',
                'categories.view',
                'orders.view',
                'orders.update',
                'orders.delete',
            ],
            'content_editor' => [
                'dashboard.view',
                'blogs.view',
                'blogs.create',
                'blogs.update',
                'blogs.delete',
                'careers.view',
                'careers.create',
                'careers.update',
                'careers.delete',
                'careers.applications.view',
                'careers.applications.update',
                'cms.view',
                'cms.update',
            ],
            'blog_editor' => [
                'dashboard.view',
                'blogs.view',
                'blogs.create',
                'blogs.update',
                'blogs.delete',
            ],
            'support_agent' => [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'orders.view',
                'orders.update',
                'artisan_applications.view',
                'artisan_applications.update',
                'careers.applications.view',
                'careers.applications.update',
                'discounts.view',
                'affiliates.view',
                'affiliates.commissions.view',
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

    public static function isSuperAdmin(?User $user): bool
    {
        return (bool) $user?->hasRole(self::SUPER_ADMIN_ROLE, self::GUARD);
    }

    /** Staff accounts, roles and permissions are managed by superadmins only, so no permission can grant more. */
    public static function abortUnlessSuperAdmin(?User $user): void
    {
        abort_unless(self::isSuperAdmin($user), 403, 'Only a superadmin can manage staff accounts, roles and permissions.');
    }

    public static function isStaff(User $user): bool
    {
        return $user->roles()->where('guard_name', self::GUARD)->exists();
    }
}
