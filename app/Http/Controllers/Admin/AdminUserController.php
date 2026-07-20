<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(): View
    {
        $admins = User::query()
            ->whereHas('roles', fn ($q) => $q->where('guard_name', AdminPermissions::GUARD))
            ->with(['roles' => fn ($q) => $q->where('guard_name', AdminPermissions::GUARD)])
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.pages.admins.index', compact('admins'));
    }

    public function create(): View
    {
        $roles = Role::query()
            ->where('guard_name', AdminPermissions::GUARD)
            ->orderBy('name')
            ->get();

        return view('admin.pages.admins.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'active' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where(fn ($q) => $q->where('guard_name', AdminPermissions::GUARD))],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => User::generateUsername($validated['name']),
            'email' => $validated['email'],
            'password' => $validated['password'],
            'active' => $request->boolean('active', true),
            'email_verified_at' => now(),
        ]);

        $this->syncAdminRoles($user, $validated['roles'] ?? []);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Admin created successfully.');
    }

    public function edit(User $admin): View
    {
        $this->ensureStaffUser($admin);

        $roles = Role::query()
            ->where('guard_name', AdminPermissions::GUARD)
            ->orderBy('name')
            ->get();

        $admin->load(['roles' => fn ($q) => $q->where('guard_name', AdminPermissions::GUARD)]);

        return view('admin.pages.admins.edit', compact('admin', 'roles'));
    }

    public function update(Request $request, User $admin): RedirectResponse
    {
        $this->ensureStaffUser($admin);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'active' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where(fn ($q) => $q->where('guard_name', AdminPermissions::GUARD))],
        ]);

        $isSelf = Auth::guard('admin')->id() === $admin->id;
        $roles = $validated['roles'] ?? [];

        if ($isSelf && ! in_array(AdminPermissions::SUPER_ADMIN_ROLE, $roles, true) && $admin->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD)) {
            return back()
                ->withInput()
                ->withErrors(['roles' => 'You cannot remove the super_admin role from your own account.']);
        }

        if ($isSelf && ! $request->boolean('active', true)) {
            return back()
                ->withInput()
                ->withErrors(['active' => 'You cannot deactivate your own account.']);
        }

        $admin->name = $validated['name'];
        $admin->email = $validated['email'];
        $admin->active = $request->boolean('active', true);

        if (! empty($validated['password'])) {
            $admin->password = $validated['password'];
        }

        $admin->save();
        $this->syncAdminRoles($admin, $roles);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Admin updated successfully.');
    }

    private function ensureStaffUser(User $user): void
    {
        if (! $user->roles()->where('guard_name', AdminPermissions::GUARD)->exists()) {
            abort(404);
        }
    }

    /**
     * @param  list<string>  $roleNames
     */
    private function syncAdminRoles(User $user, array $roleNames): void
    {
        $roles = Role::query()
            ->where('guard_name', AdminPermissions::GUARD)
            ->whereIn('name', $roleNames)
            ->get();

        $user->syncRoles($roles);
    }
}
