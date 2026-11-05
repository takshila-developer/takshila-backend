<?php

use App\Support\AdminPermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** @var list<string> */
    private const BLOG_PERMISSIONS = [
        'dashboard.view',
        'blogs.view',
        'blogs.create',
        'blogs.update',
        'blogs.delete',
    ];

    public function up(): void
    {
        $guard = AdminPermissions::GUARD;

        foreach (self::BLOG_PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        $role = Role::findOrCreate('blog_editor', $guard);
        $role->syncPermissions(self::BLOG_PERMISSIONS);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = Role::query()
            ->where('name', 'blog_editor')
            ->where('guard_name', AdminPermissions::GUARD)
            ->first();

        if ($role) {
            $role->syncPermissions([]);
            $role->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
