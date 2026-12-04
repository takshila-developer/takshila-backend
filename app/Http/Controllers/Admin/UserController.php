<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Hub\HubEvents;
use App\Models\AffiliateCommission;
use App\Models\Engagement;
use App\Models\OrderItem;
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
                    'is_onboarded',
                    'email_verified_at',
                    'created_at',
                ])
                ->selectSub(function ($query) {
                    $query->from('sessions')
                        ->selectRaw('MAX(last_activity)')
                        ->whereColumn('sessions.user_id', 'users.id');
                }, 'last_seen_at')
                ->with('roles')
                ->latest('id');

            $this->applyUserFilters($users, $request);

            return DataTables::of($users)
                ->editColumn('name', function (User $user) {
                    $rolesHtml = $user->roles->isEmpty()
                        ? ''
                        : '<div class="mt-1">'.$user->roles
                            ->map(function ($role) {
                                $class = $role->guard_name === 'web' ? 'bg-info' : 'bg-primary';

                                return '<span class="badge '.$class.' me-1 mb-1" title="'.e($role->name).'">'.e(
                                    $role->guard_name === 'web'
                                        ? \App\Support\UserPermissions::roleLabel($role->name)
                                        : \App\Support\AdminPermissions::roleLabel($role->name)
                                ).'</span>';
                            })
                            ->implode('').'</div>';

                    return '<div>'
                        .'<a href="'.route('admin.users.show', $user).'" class="text-primary fw-medium">'.e($user->name).'</a>'
                        .$rolesHtml
                        .'</div>';
                })
                ->addColumn('user_info', function (User $user) {
                    $username = $user->username
                        ? '<div class="fw-medium text-dark">@'.e($user->username).'</div>'
                        : '<div class="text-muted">—</div>';

                    $verifiedBadge = $user->email_verified_at
                        ? ' <span class="badge bg-success">Verified</span>'
                        : ' <span class="badge bg-warning">Unverified</span>';

                    $email = $user->email
                        ? '<div class="text-muted small d-flex align-items-center flex-wrap gap-1">'
                            .'<span>'.e($user->email).'</span>'
                            .$verifiedBadge
                            .'</div>'
                        : '';

                    return $username.$email;
                })
                ->addColumn('avatar', function (User $user) {
                    $url = $this->avatarUrl($user);

                    if ($url) {
                        return '<img src="'.e($url).'" alt="" class="rounded-circle" width="36" height="36" style="object-fit:cover">';
                    }

                    return '<div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-label-secondary text-muted" style="width:36px;height:36px;font-size:12px">'.e(mb_strtoupper(mb_substr($user->name ?: 'U', 0, 1))).'</div>';
                })
                ->addColumn('joined', function (User $user) {
                    if (! $user->created_at) {
                        return '<span class="text-muted">—</span>';
                    }

                    return '<div>'.e($user->created_at->format('M d, Y')).'</div>'
                        .'<div class="text-muted small">'.e($user->created_at->format('h:i A')).'</div>';
                })
                ->addColumn('last_seen', function (User $user) {
                    $ts = (int) ($user->last_seen_at ?? 0);
                    if ($ts <= 0) {
                        return '<span class="text-muted">Never</span>';
                    }

                    try {
                        $date = \Illuminate\Support\Carbon::createFromTimestamp($ts);
                    } catch (\Exception $e) {
                        return '<span class="text-muted">—</span>';
                    }

                    return '<div>'.e($date->diffForHumans()).'</div>'
                        .'<div class="text-muted small">'.e($date->format('M d, Y h:i A')).'</div>';
                })
                ->addColumn('artisan', function (User $user) {
                    return $user->is_artisan
                        ? '<span class="badge bg-success">Yes</span>'
                        : '<span class="text-muted">No</span>';
                })
                ->addColumn('status', function (User $user) {
                    $checked = $user->active ? ' checked' : '';
                    $disabled = Auth::guard('admin')->id() === $user->id ? ' disabled' : '';
                    $switchId = 'user-status-'.$user->id;

                    return '
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input toggle-status" id="'.$switchId.'" data-id="'.$user->id.'"'.$checked.$disabled.'>
                        <label class="custom-control-label" for="'.$switchId.'"></label>
                    </div>';
                })
                ->addColumn('action', function (User $user) {
                    $items = [];

                    if (auth('admin')->user()?->can('users.view')) {
                        $items[] = '<a class="dropdown-item" href="'.route('admin.users.show', $user).'"><i class="mdi mdi-eye-outline mr-1"></i> View</a>';
                    }
                    if (auth('admin')->user()?->can('users.update')) {
                        $items[] = '<a class="dropdown-item" href="'.route('admin.users.edit', $user).'"><i class="mdi mdi-pencil-outline mr-1"></i> Edit</a>';
                    }
                    if (auth('admin')->user()?->can('users.delete') && Auth::guard('admin')->id() !== $user->id) {
                        $items[] = '<div class="dropdown-divider"></div>';
                        $items[] = '<a class="dropdown-item text-danger delete-user" href="javascript:void(0);" data-id="'.$user->id.'"><i class="mdi mdi-delete-outline mr-1"></i> Delete</a>';
                    }

                    if ($items === []) {
                        return '<span class="text-muted">—</span>';
                    }

                    return '
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            '.implode('', $items).'
                        </div>
                    </div>';
                })
                ->rawColumns(['name', 'user_info', 'avatar', 'joined', 'last_seen', 'artisan', 'status', 'action'])
                ->filterColumn('user_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('username', 'like', "%{$keyword}%")
                            ->orWhere('email', 'like', "%{$keyword}%");
                    });
                })
                ->orderColumn('joined', 'created_at $1')
                ->orderColumn('last_seen', 'last_seen_at $1')
                ->make(true);
        }

        return view('admin.pages.users.index', [
            'stats' => [
                'total' => User::count(),
                'active' => User::where('active', true)->count(),
                'artisans' => User::where('is_artisan', true)->count(),
                'verified' => User::whereNotNull('email_verified_at')->count(),
                'onboarded' => User::where('is_onboarded', true)->count(),
                'new_this_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'roles' => Role::query()
                ->where('guard_name', UserPermissions::GUARD)
                ->orderBy('name')
                ->get(['name']),
        ]);
    }

    private function applyUserFilters($query, Request $request): void
    {
        if ($request->filled('active') && in_array($request->input('active'), ['0', '1'], true)) {
            $query->where('active', $request->input('active') === '1');
        }

        if ($request->filled('is_artisan') && in_array($request->input('is_artisan'), ['0', '1'], true)) {
            $query->where('is_artisan', $request->input('is_artisan') === '1');
        }

        if ($request->filled('email_verified') && in_array($request->input('email_verified'), ['0', '1'], true)) {
            if ($request->input('email_verified') === '1') {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        if ($request->filled('is_onboarded') && in_array($request->input('is_onboarded'), ['0', '1'], true)) {
            $query->where('is_onboarded', $request->input('is_onboarded') === '1');
        }

        if ($request->filled('role')) {
            $role = (string) $request->input('role');
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role)->where('guard_name', UserPermissions::GUARD);
            });
        }

        if ($request->filled('date_from')) {
            try {
                $query->where('created_at', '>=', \Illuminate\Support\Carbon::parse($request->input('date_from'))->startOfDay());
            } catch (\Exception) {
            }
        }

        if ($request->filled('date_to')) {
            try {
                $query->where('created_at', '<=', \Illuminate\Support\Carbon::parse($request->input('date_to'))->endOfDay());
            } catch (\Exception) {
            }
        }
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
        $user->load(['roles', 'affiliateAccount', 'referredBy:id,name,email']);
        $user->loadCount([
            'products',
            'orders',
            'engagements',
            'likes',
            'comments',
            'reviews',
            'posts',
            'wishlists',
            'referrals',
            'discountRedemptions',
        ]);

        $orderAgg = $user->orders()
            ->selectRaw("
                count(*) as total,
                sum(case when payment_status = 'paid' then 1 else 0 end) as paid,
                coalesce(sum(case when payment_status = 'paid' then amount else 0 end), 0) as spent
            ")
            ->first();

        $communityProducts = (int) $user->products()->where('is_community_uploaded', true)->count();
        $activeProducts = (int) $user->products()->where('is_active', true)->count();

        $artisanAgg = OrderItem::query()
            ->whereHas('product', fn ($q) => $q->where('user_id', $user->id))
            ->selectRaw('
                count(*) as items,
                coalesce(sum(amount), 0) as sales,
                coalesce(sum(commission), 0) as commission,
                coalesce(sum(royalties), 0) as royalties
            ')
            ->first();

        $affiliateAgg = AffiliateCommission::query()
            ->where('affiliate_user_id', $user->id)
            ->selectRaw("
                count(*) as total,
                coalesce(sum(case when status = 'paid' then commission_amount else 0 end), 0) as paid,
                coalesce(sum(case when status in ('pending','approved') then commission_amount else 0 end), 0) as outstanding
            ")
            ->first();

        $stats = [
            'products' => (int) ($user->products_count ?? 0),
            'community_products' => $communityProducts,
            'active_products' => $activeProducts,
            'posts' => (int) ($user->posts_count ?? 0),
            'orders' => (int) ($orderAgg->total ?? $user->orders_count ?? 0),
            'paid_orders' => (int) ($orderAgg->paid ?? 0),
            'spent' => (float) ($orderAgg->spent ?? 0),
            'likes' => (int) ($user->likes_count ?? 0),
            'comments' => (int) ($user->comments_count ?? 0),
            'reviews' => (int) ($user->reviews_count ?? 0),
            'wishlists' => (int) ($user->wishlists_count ?? 0),
            'referrals' => (int) ($user->referrals_count ?? 0),
            'redemptions' => (int) ($user->discount_redemptions_count ?? 0),
            'artisan_items' => (int) ($artisanAgg->items ?? 0),
            'artisan_sales' => (float) ($artisanAgg->sales ?? 0),
            'artisan_commission' => (float) ($artisanAgg->commission ?? 0),
            'artisan_royalties' => (float) ($artisanAgg->royalties ?? 0),
            'affiliate_commissions' => (int) ($affiliateAgg->total ?? 0),
            'affiliate_paid' => (float) ($affiliateAgg->paid ?? 0),
            'affiliate_outstanding' => (float) ($affiliateAgg->outstanding ?? 0),
        ];

        $engagements = Engagement::where('user_id', $user->id)
            ->with('engageable')
            ->latest('created_at')
            ->limit(20)
            ->get();

        $orders = $user->orders()
            ->with(['items.product:id,name'])
            ->latest('created_at')
            ->limit(10)
            ->get();

        $products = $user->products()
            ->with('mediaItems')
            ->latest('created_at')
            ->limit(12)
            ->get();

        $posts = $user->posts()
            ->latest('created_at')
            ->limit(8)
            ->get();

        $artisanApplication = $user->artisanApplications()->latest('id')->first();
        $avatarUrl = $this->avatarUrl($user);
        $imageUrlService = $this->imageUrlService;
        $socialLinks = is_array($user->social_links) ? array_filter($user->social_links) : [];

        return view('admin.pages.users.show', compact(
            'user',
            'stats',
            'engagements',
            'orders',
            'products',
            'posts',
            'artisanApplication',
            'imageUrlService',
            'avatarUrl',
            'socialLinks',
        ));
    }

    public function edit(User $user): View
    {
        $this->authorizeTargetUser($user);
        $user->load('roles');

        return view('admin.pages.users.edit', [
            'user' => $user,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTargetUser($user);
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
        $this->authorizeTargetUser($user);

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
        $this->authorizeTargetUser($user);

        if (Auth::guard('admin')->id() === $user->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        $user->delete();

        // The hub then erases the person, their events and emails.
        app(HubEvents::class)->send('account_deleted', $user);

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
            'roles.*' => ['integer', $this->assignableRoleRule()],
        ]);
    }

    private function actorIsSuperAdmin(): bool
    {
        return AdminPermissions::isSuperAdmin(Auth::guard('admin')->user());
    }

    /** Staff accounts (any admin-guard role) can only be changed by a superadmin. */
    private function authorizeTargetUser(User $user): void
    {
        abort_if(
            ! $this->actorIsSuperAdmin() && AdminPermissions::isStaff($user),
            403,
            'Only a superadmin can change staff accounts.'
        );
    }

    private function assignableRoleRule(): \Illuminate\Validation\Rules\Exists
    {
        $rule = Rule::exists('roles', 'id');

        return $this->actorIsSuperAdmin() ? $rule : $rule->where('guard_name', UserPermissions::GUARD);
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
            ->when(! $this->actorIsSuperAdmin(), fn ($q) => $q->where('guard_name', UserPermissions::GUARD))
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
