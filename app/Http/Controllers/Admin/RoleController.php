<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->where('guard_name', AdminPermissions::GUARD)
            ->withCount('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->get();

        return view('admin.pages.roles.index', compact('roles'));
    }

    public function create(): View
    {
        $permissionGroups = AdminPermissions::grouped();

        return view('admin.pages.roles.create', compact('permissionGroups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRole($request);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => AdminPermissions::GUARD,
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function edit(Role $role): View|RedirectResponse
    {
        if ($role->guard_name !== AdminPermissions::GUARD) {
            abort(404);
        }

        $role->load('permissions');
        $permissionGroups = AdminPermissions::grouped();
        $selectedPermissions = $role->permissions->pluck('name')->all();

        return view('admin.pages.roles.edit', compact('role', 'permissionGroups', 'selectedPermissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->guard_name !== AdminPermissions::GUARD) {
            abort(404);
        }

        $isSuperAdmin = $role->name === AdminPermissions::SUPER_ADMIN_ROLE;

        $validated = $this->validateRole($request, $role->id, $isSuperAdmin);

        if ($isSuperAdmin) {
            $role->syncPermissions(AdminPermissions::all());
        } else {
            $role->name = $validated['name'];
            $role->save();
            $role->syncPermissions($validated['permissions'] ?? []);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->guard_name !== AdminPermissions::GUARD) {
            abort(404);
        }

        if ($role->name === AdminPermissions::SUPER_ADMIN_ROLE) {
            return back()->withErrors(['role' => 'The super_admin role cannot be deleted.']);
        }

        if ($role->users()->count() > 0) {
            return back()->withErrors(['role' => 'This role is assigned to one or more admins. Reassign them first.']);
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    private function validateRole(Request $request, ?int $ignoreId = null, bool $isSuperAdmin = false): array
    {
        $nameRules = [
            'required',
            'string',
            'max:125',
            'regex:/^[a-z0-9_]+$/',
            Rule::unique('roles', 'name')
                ->where(fn ($q) => $q->where('guard_name', AdminPermissions::GUARD))
                ->ignore($ignoreId),
        ];

        if ($isSuperAdmin) {
            // Name is locked for super_admin; still accept posted name for form convenience.
            return [
                'name' => AdminPermissions::SUPER_ADMIN_ROLE,
                'permissions' => AdminPermissions::all(),
            ];
        }

        return $request->validate([
            'name' => $nameRules,
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'string',
                Rule::in(AdminPermissions::all()),
            ],
        ], [
            'name.regex' => 'Role name may only contain lowercase letters, numbers, and underscores.',
        ]);
    }
}
