<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Engagement;
use App\Models\User;
use App\Services\ImageUrlService;
use App\Support\AdminPermissions;
use App\Support\UserPermissions;
use Illuminate\Http\JsonResponse;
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
    public function __construct(
        private readonly ImageUrlService $imageUrlService,
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $users = User::query()
                ->select([
                    'id',
                    'name',
                    'username',
                    'email',
                    'avatar',
                    'active',
                    'is_artisan',
                    'email_verified_at',
                    'created_at',
                ])
                ->with('roles')
                ->latest('id');

            return DataTables::of($users)
                ->editColumn('name', function (User $user) {
                    return '<a href="'.route('admin.users.show', $user).'" class="text-primary fw-medium">'.e($user->name).'</a>';
                })
                ->addColumn('avatar', function (User $user) {
                    $url = $this->avatarUrl($user);

                    if ($url) {
                        return '<img src="'.e($url).'" alt="" class="rounded-circle" width="36" height="36" style="object-fit:cover">';
                    }

                    return '<div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-label-secondary text-muted" style="width:36px;height:36px;font-size:12px">'.e(mb_strtoupper(mb_substr($user->name ?: 'U', 0, 1))).'</div>';
                })
                ->addColumn('roles', function (User $user) {
                    if ($user->roles->isEmpty()) {
                        return '<span class="text-muted">—</span>';
                    }

                    return $user->roles
                        ->map(function ($role) {
                            $class = $role->guard_name === 'web' ? 'bg-info' : 'bg-primary';

                            return '<span class="badge '.$class.' me-1 mb-1" title="'.e($role->name).'">'.e(
                                $role->guard_name === 'web'
                                    ? \App\Support\UserPermissions::roleLabel($role->name)
                                    : \App\Support\AdminPermissions::roleLabel($role->name)
                            ).'</span>';
                        })
                        ->implode(' ');
                })
                ->addColumn('artisan', function (User $user) {
                    return $user->is_artisan
                        ? '<span class="badge bg-success">Yes</span>'
                        : '<span class="text-muted">No</span>';
                })
                ->addColumn('email_verified', function (User $user) {
                    return $user->email_verified_at
                        ? '<span class="badge bg-success">Verified</span>'
                        : '<span class="badge bg-warning">Unverified</span>';
                })
                ->addColumn('status', function (User $user) {
                    $btnClass = $user->active ? 'btn-success' : 'btn-secondary';
                    $label = $user->active ? 'Active' : 'Inactive';
                    $disabled = Auth::guard('admin')->id() === $user->id ? ' disabled' : '';

                    return '<button type="button" class="btn btn-sm toggle-status '.$btnClass.'" data-id="'.$user->id.'"'.$disabled.'>'.$label.'</button>';
                })
                ->addColumn('action', function (User $user) {
                    $buttons = [];

                    if (auth('admin')->user()?->can('users.view')) {
                        $buttons[] = '<a class="btn btn-sm btn-outline-secondary" href="'.route('admin.users.show', $user).'">View</a>';
                    }
                    if (auth('admin')->user()?->can('users.update')) {
                        $buttons[] = '<a class="btn btn-sm btn-outline-primary" href="'.route('admin.users.edit', $user).'">Edit</a>';
                    }
                    if (auth('admin')->user()?->can('users.delete') && Auth::guard('admin')->id() !== $user->id) {
                        $buttons[] = '<button type="button" class="btn btn-sm btn-outline-danger delete-user" data-id="'.$user->id.'">Delete</button>';
                    }

                    return '<div class="d-flex gap-1 flex-wrap">'.implode('', $buttons).'</div>';
                })
                ->rawColumns(['name', 'avatar', 'roles', 'artisan', 'email_verified', 'status', 'action'])
                ->make(true);
        }

        return view('admin.pages.users.index');
    }

    public function create(): View
    {
        return view('admin.pages.users.create', [
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedUserData($request);

        $username = filled($validated['username'] ?? null)
            ? $validated['username']
            : User::generateUsername($validated['name']);

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'dob' => $validated['dob'] ?? null,
            'school' => $validated['school'] ?? null,
            'location' => $validated['location'] ?? null,
            'active' => $request->boolean('active', true),
            'email_verified_at' => $request->boolean('email_verified') ? now() : null,
        ]);

        $this->syncUserRoles($user, $validated['roles'] ?? []);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user): View
    {
        $user->load('roles');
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

        $avatarUrl = $this->avatarUrl($user);
        $imageUrlService = $this->imageUrlService;

        return view('admin.pages.users.show', compact(
            'user',
            'engagements',
            'orders',
            'products',
            'imageUrlService',
            'avatarUrl',
        ));
    }

    public function edit(User $user): View
    {
        $user->load('roles');

        return view('admin.pages.users.edit', [
            'user' => $user,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validatedUserData($request, $user);
        $isSelf = Auth::guard('admin')->id() === $user->id;
        $roleIds = array_map('intval', $validated['roles'] ?? []);

        if ($response = $this->guardSelfUpdate($request, $user, $isSelf, $roleIds)) {
            return $response;
        }

        $username = filled($validated['username'] ?? null)
            ? $validated['username']
            : ($user->username ?: User::generateUsername($validated['name']));

        $user->fill([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'dob' => $validated['dob'] ?? null,
            'school' => $validated['school'] ?? null,
            'location' => $validated['location'] ?? null,
            'active' => $request->boolean('active', true),
        ]);

        $user->email_verified_at = $request->boolean('email_verified')
            ? ($user->email_verified_at ?? now())
            : null;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();
        $this->syncUserRoles($user, $roleIds);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function userToggleStatus(Request $request): JsonResponse
    {
        $user = User::query()->findOrFail($request->integer('id'));

        if (Auth::guard('admin')->id() === $user->id) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        $user->active = ! $user->active;
        $user->save();

        return response()->json([
            'success' => true,
            'status' => $user->active,
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        if (Auth::guard('admin')->id() === $user->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.',
        ]);
    }

    private function validatedUserData(Request $request, ?User $user = null): array
    {
        $isUpdate = $user !== null;

        if (! $request->filled('username')) {
            $request->merge(['username' => null]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [$isUpdate ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
            'dob' => ['nullable', 'date'],
            'school' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'active' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
            'is_artisan' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);
    }

    /**
     * @param  list<int>  $roleIds
     */
    private function guardSelfUpdate(Request $request, User $user, bool $isSelf, array $roleIds): ?RedirectResponse
    {
        if (! $isSelf) {
            return null;
        }

        $superAdminRoleId = Role::query()
            ->where('guard_name', AdminPermissions::GUARD)
            ->where('name', AdminPermissions::SUPER_ADMIN_ROLE)
            ->value('id');

        if (
            $superAdminRoleId
            && $user->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD)
            && ! in_array((int) $superAdminRoleId, $roleIds, true)
        ) {
            return back()
                ->withInput()
                ->withErrors(['roles' => 'You cannot remove the superadmin role from your own account.']);
        }

        if (! $request->boolean('active', true)) {
            return back()
                ->withInput()
                ->withErrors(['active' => 'You cannot deactivate your own account.']);
        }

        return null;
    }

    private function assignableRoles()
    {
        return Role::query()
            ->orderBy('guard_name')
            ->orderBy('name')
            ->get()
            ->groupBy('guard_name');
    }

    /**
     * @param  list<int|string>  $roleIds
     */
    private function syncUserRoles(User $user, array $roleIds): void
    {
        $hadMerchant = $user->hasRole(UserPermissions::MERCHANT_ROLE, UserPermissions::GUARD);

        $roles = Role::query()
            ->whereIn('id', $roleIds)
            ->get();

        $customerRole = Role::findOrCreate(
            UserPermissions::CUSTOMER_ROLE,
            UserPermissions::GUARD
        );
        $roles->push($customerRole);

        $user->syncRoles($roles);

        $user = $user->fresh();
        UserPermissions::syncArtisanFlag($user);

        $hasMerchant = $user->hasRole(UserPermissions::MERCHANT_ROLE, UserPermissions::GUARD);

        // Kick existing artisan portal sessions when merchant access is revoked.
        if ($hadMerchant && ! $hasMerchant) {
            $user->tokens()->delete();
        }
    }

    private function avatarUrl(User $user): ?string
    {
        if (! $user->avatar) {
            return null;
        }

        if (str_starts_with($user->avatar, 'http://') || str_starts_with($user->avatar, 'https://')) {
            return $user->avatar;
        }

        return $this->imageUrlService->getImageUrl($user->avatar);
    }
}
