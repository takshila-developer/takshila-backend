<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Engagement;
use App\Models\User;
use App\Services\ImageUrlService;
use App\Support\AdminPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $users = User::select(['id', 'name', 'email', 'avatar', 'google_id', 'facebook_id', 'active', 'email_verified_at', 'created_at'])
                ->with(['roles' => fn ($q) => $q->where('guard_name', AdminPermissions::GUARD)])
                ->withCount('products')
                ->latest('created_at');

            return DataTables::of($users)
                ->editColumn('name', function ($user) {
                    return '<a href="'.route('admin.users.show', $user).'" class="text-primary fw-medium">'.e($user->name).'</a>';
                })
                ->addColumn('avatar', function ($user) {
                    if ($user->avatar) {
                        return '<img src="'.e($user->avatar).'" alt="Avatar" class="rounded-circle" width="40" height="40" style="object-fit: cover;">';
                    }
                    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>';

                    return '<div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-muted" style="width:40px;height:40px;overflow:hidden">'.$svg.'</div>';
                })
                ->addColumn('roles', function ($user) {
                    if ($user->roles->isEmpty()) {
                        return '<span class="text-muted">—</span>';
                    }

                    return $user->roles
                        ->map(fn ($role) => '<span class="badge bg-primary me-1">'.e($role->name).'</span>')
                        ->implode(' ');
                })
                ->addColumn('total_products', function ($user) {
                    return '<span class="badge bg-info">'.($user->products_count ?? 0).'</span>';
                })
                ->addColumn('email_verified', function ($user) {
                    if ($user->email_verified_at) {
                        return '<span class="badge bg-success"><i class="bx bx-check-circle me-1"></i>Verified</span>';
                    }

                    return '<span class="badge bg-warning"><i class="bx bx-x-circle me-1"></i>Not Verified</span>';
                })
                ->addColumn('status', function ($user) {
                    $btnClass = $user->active ? 'btn-success' : 'btn-danger';
                    $statusText = $user->active ? 'Active' : 'Inactive';

                    return '<button class="btn btn-sm toggle-status '.$btnClass.'" data-id="'.$user->id.'">'.$statusText.'</button>';
                })
                ->addColumn('action', function ($user) {
                    $editUrl = route('admin.users.edit', $user);
                    $showUrl = route('admin.users.show', $user);

                    return '
                    <div class="dropdown">
                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                            <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="'.$showUrl.'">
                                <i class="bx bx-user me-1"></i> View Profile
                            </a>
                            <a class="dropdown-item" href="'.$editUrl.'">
                                <i class="bx bx-edit me-1"></i> Edit
                            </a>
                            <a class="dropdown-item delete-user" href="javascript:void(0);" data-id="'.$user->id.'">
                                <i class="bx bx-trash me-1"></i> Delete
                            </a>
                        </div>
                    </div>';
                })
                ->rawColumns(['name', 'avatar', 'roles', 'total_products', 'email_verified', 'status', 'action'])
                ->make(true);
        }

        return view('admin.pages.users.index');
    }

    public function create(): View
    {
        $roles = $this->adminRoles();

        return view('admin.pages.users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
            'dob' => ['nullable', 'date'],
            'school' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'active' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
            'is_artisan' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where(fn ($q) => $q->where('guard_name', AdminPermissions::GUARD))],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'dob' => $validated['dob'] ?? null,
            'school' => $validated['school'] ?? null,
            'location' => $validated['location'] ?? null,
            'active' => $request->boolean('active', true),
            'email_verified_at' => $request->boolean('email_verified') ? now() : null,
            'is_artisan' => $request->boolean('is_artisan'),
            'artisan_approved_at' => $request->boolean('is_artisan') ? now() : null,
        ]);

        $this->syncAdminRoles($user, $validated['roles'] ?? []);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        $user->load(['roles' => fn ($q) => $q->where('guard_name', AdminPermissions::GUARD)]);
        $user->loadCount(['products', 'orders', 'engagements', 'likes', 'comments', 'reviews']);

        $engagements = Engagement::where('user_id', $user->id)
            ->with('engageable')
            ->latest('created_at')
            ->limit(50)
            ->get();

        $orders = $user->orders()
            ->with('product')
            ->latest('created_at')
            ->limit(20)
            ->get();

        $products = $user->products()
            ->latest('created_at')
            ->limit(24)
            ->get();

        $imageUrlService = new ImageUrlService;

        return view('admin.pages.users.show', compact('user', 'engagements', 'orders', 'products', 'imageUrlService'));
    }

    public function edit(User $user): View
    {
        $roles = $this->adminRoles();
        $user->load(['roles' => fn ($q) => $q->where('guard_name', AdminPermissions::GUARD)]);

        return view('admin.pages.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
            'dob' => ['nullable', 'date'],
            'school' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'active' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
            'is_artisan' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where(fn ($q) => $q->where('guard_name', AdminPermissions::GUARD))],
        ]);

        $isSelf = Auth::guard('admin')->id() === $user->id;
        $roles = $validated['roles'] ?? [];

        if ($isSelf && ! in_array(AdminPermissions::SUPER_ADMIN_ROLE, $roles, true) && $user->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD)) {
            return back()
                ->withInput()
                ->withErrors(['roles' => 'You cannot remove the super_admin role from your own account.']);
        }

        if ($isSelf && ! $request->boolean('active', true)) {
            return back()
                ->withInput()
                ->withErrors(['active' => 'You cannot deactivate your own account.']);
        }

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->dob = $validated['dob'] ?? null;
        $user->school = $validated['school'] ?? null;
        $user->location = $validated['location'] ?? null;
        $user->active = $request->boolean('active', true);

        if ($request->boolean('email_verified')) {
            $user->email_verified_at = $user->email_verified_at ?? now();
        } else {
            $user->email_verified_at = null;
        }

        $isArtisan = $request->boolean('is_artisan');
        $user->is_artisan = $isArtisan;
        $user->artisan_approved_at = $isArtisan
            ? ($user->artisan_approved_at ?? now())
            : null;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();
        $this->syncAdminRoles($user, $roles);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function userToggleStatus(Request $request)
    {
        $user = User::findOrFail($request->id);

        if (Auth::guard('admin')->id() === $user->id) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        $user->active = ! $user->active;
        $user->save();

        return response()->json(['status' => $user->active]);
    }

    public function destroy($id)
    {
        if (Auth::guard('admin')->id() == $id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        User::destroy($id);

        return response()->json(['success' => true]);
    }

    private function adminRoles()
    {
        return Role::query()
            ->where('guard_name', AdminPermissions::GUARD)
            ->orderBy('name')
            ->get();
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
