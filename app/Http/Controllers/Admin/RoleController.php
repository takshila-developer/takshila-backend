<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminPermissions;
use App\Support\UserPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $guard = $request->query('guard', AdminPermissions::GUARD);

        if (! in_array($guard, [AdminPermissions::GUARD, UserPermissions::GUARD], true)) {
            $guard = AdminPermissions::GUARD;
        }

        $roles = Role::query()
            ->where('guard_name', $guard)
            ->withCount('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->get();

        $counts = [
            AdminPermissions::GUARD => Role::query()->where('guard_name', AdminPermissions::GUARD)->count(),
            UserPermissions::GUARD => Role::query()->where('guard_name', UserPermissions::GUARD)->count(),
        ];

        return view('admin.pages.roles.index', compact('roles', 'guard', 'counts'));
    }

    public function create(Request $request): View
    {
        return view('admin.pages.roles.create', [
            'adminPermissionGroups' => AdminPermissions::grouped(),
            'userPermissionGroups' => UserPermissions::grouped(),
            'defaultGuard' => in_array($request->query('guard'), [AdminPermissions::GUARD, UserPermissions::GUARD], true)
                ? $request->query('guard')
                : AdminPermissions::GUARD,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        AdminPermissions::abortUnlessSuperAdmin($request->user('admin'));

        $validated = $this->validateRole($request);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => $validated['guard_name'],
            'affiliate_bonus_percentage' => $validated['affiliate_bonus_percentage'] ?? 0,
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index', ['guard' => $role->guard_name])
            ->with('success', 'Role created successfully.');
    }

    public function edit(Role $role): View|RedirectResponse
    {
        $role->load('permissions');
        $permissionGroups = $this->permissionGroupsForGuard($role->guard_name);
        $selectedPermissions = $role->permissions->pluck('name')->all();

        return view('admin.pages.roles.edit', compact('role', 'permissionGroups', 'selectedPermissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        AdminPermissions::abortUnlessSuperAdmin($request->user('admin'));

        $isSuperAdmin = $role->guard_name === AdminPermissions::GUARD
            && $role->name === AdminPermissions::SUPER_ADMIN_ROLE;

        $validated = $this->validateRole($request, $role->id, $isSuperAdmin, $role->guard_name);

        if ($isSuperAdmin) {
            $role->syncPermissions(AdminPermissions::all());
        } else {
            $role->name = $validated['name'];
            if ($role->guard_name === UserPermissions::GUARD) {
                $role->affiliate_bonus_percentage = $validated['affiliate_bonus_percentage'] ?? 0;
            }
            $role->save();
            $role->syncPermissions($validated['permissions'] ?? []);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index', ['guard' => $role->guard_name])
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        AdminPermissions::abortUnlessSuperAdmin(request()->user('admin'));

        if ($role->guard_name === AdminPermissions::GUARD && $role->name === AdminPermissions::SUPER_ADMIN_ROLE) {
            return back()->withErrors(['role' => 'The superadmin role cannot be deleted.']);
        }

        if ($role->users()->count() > 0) {
            return back()->withErrors(['role' => 'This role is assigned to one or more users. Reassign them first.']);
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function permissionGroupsForGuard(string $guard): array
    {
        return $guard === UserPermissions::GUARD
            ? UserPermissions::grouped()
            : AdminPermissions::grouped();
    }

    /**
     * @return list<string>
     */
    private function permissionNamesForGuard(string $guard): array
    {
        return $guard === UserPermissions::GUARD
            ? UserPermissions::all()
            : AdminPermissions::all();
    }

    private function validateRole(
        Request $request,
        ?int $ignoreId = null,
        bool $isSuperAdmin = false,
        ?string $lockedGuard = null,
    ): array {
        if ($isSuperAdmin) {
            return [
                'name' => AdminPermissions::SUPER_ADMIN_ROLE,
                'guard_name' => AdminPermissions::GUARD,
                'permissions' => AdminPermissions::all(),
            ];
        }

        $guard = $lockedGuard ?? $request->input('guard_name', AdminPermissions::GUARD);

        $maxBonus = (float) config('affiliate.max_commission_percentage', 15);

        $rules = [
            'name' => [
                'required',
                'string',
                'max:125',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('roles', 'name')
                    ->where(fn ($q) => $q->where('guard_name', $guard))
                    ->ignore($ignoreId),
            ],
            'guard_name' => $lockedGuard
                ? ['nullable']
                : ['required', Rule::in([AdminPermissions::GUARD, UserPermissions::GUARD])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'string',
                Rule::in($this->permissionNamesForGuard($guard)),
            ],
        ];

        if ($guard === UserPermissions::GUARD) {
            $rules['affiliate_bonus_percentage'] = [
                'nullable',
                'numeric',
                'min:0',
                'max:'.$maxBonus,
            ];
        }

        $validated = $request->validate($rules, [
            'name.regex' => 'Role name may only contain lowercase letters, numbers, and underscores.',
        ]);

        $validated['guard_name'] = $lockedGuard ?? $validated['guard_name'];

        if ($validated['guard_name'] !== UserPermissions::GUARD) {
            $validated['affiliate_bonus_percentage'] = 0;
        } else {
            $validated['affiliate_bonus_percentage'] = round(
                (float) ($validated['affiliate_bonus_percentage'] ?? 0),
                2
            );
        }

        return $validated;
    }
}
