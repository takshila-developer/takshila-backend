<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateAccount;
use App\Models\AffiliateCommission;
use App\Models\User;
use App\Services\AffiliateCommissionResolver;
use App\Support\UserPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class AffiliateAccountController extends Controller
{
    public function __construct(
        private AffiliateCommissionResolver $commissionResolver
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $accounts = AffiliateAccount::query()
                ->with(['user:id,name,email', 'user.roles'])
                ->latest('created_at');

            return DataTables::of($accounts)
                ->addColumn('user_label', function (AffiliateAccount $account) {
                    if (! $account->user) {
                        return '—';
                    }

                    return e($account->user->name).'<br><small class="text-muted">'.e($account->user->email).'</small>';
                })
                ->filterColumn('user_label', function ($query, $keyword) {
                    $query->whereHas('user', function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                            ->orWhere('email', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('share_link', function (AffiliateAccount $account) {
                    $url = $account->shareUrl();

                    return '<code class="small">?ref='.e($account->slug).'</code>'
                        .'<br><a href="'.e($url).'" target="_blank" rel="noopener" class="small">Open link</a>';
                })
                ->addColumn('status_label', function (AffiliateAccount $account) {
                    $map = [
                        AffiliateAccount::STATUS_PENDING => 'warning',
                        AffiliateAccount::STATUS_ACTIVE => 'success',
                        AffiliateAccount::STATUS_SUSPENDED => 'danger',
                    ];
                    $class = $map[$account->status] ?? 'secondary';

                    return '<span class="badge bg-'.$class.'">'.e(ucfirst($account->status)).'</span>';
                })
                ->addColumn('commission_label', function (AffiliateAccount $account) {
                    return $this->commissionLabelHtml($account);
                })
                ->addColumn('balances', function (AffiliateAccount $account) {
                    return 'Pending: '.e(number_format((float) $account->balance_pending, 2))
                        .'<br>Available: '.e(number_format((float) $account->balance_available, 2))
                        .'<br>Paid: '.e(number_format((float) $account->balance_paid, 2));
                })
                ->editColumn('created_at', function (AffiliateAccount $account) {
                    return $account->created_at ? $account->created_at->format('Y-m-d H:i') : '—';
                })
                ->addColumn('action', function (AffiliateAccount $account) {
                    $items = '';

                    if (Auth::user()?->can('affiliates.view')) {
                        $items .= '<a class="dropdown-item" href="'.route('admin.affiliates.show', $account->id).'">
                            <i class="mdi mdi-eye-outline mr-1"></i> View
                        </a>';
                    }

                    if (Auth::user()?->can('affiliates.update')) {
                        $items .= '<a class="dropdown-item" href="'.route('admin.affiliates.edit', $account->id).'">
                            <i class="mdi mdi-pencil-outline mr-1"></i> Edit
                        </a>';
                    }

                    if (Auth::user()?->can('affiliates.delete')) {
                        $items .= '<a class="dropdown-item delete-affiliate text-danger" href="javascript:void(0);" data-id="'.$account->id.'">
                            <i class="mdi mdi-delete-outline mr-1"></i> Delete
                        </a>';
                    }

                    return '
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            '.$items.'
                        </div>
                    </div>';
                })
                ->rawColumns(['user_label', 'share_link', 'status_label', 'commission_label', 'balances', 'action'])
                ->make(true);
        }

        return view('admin.pages.affiliates.index');
    }

    public function create()
    {
        return view('admin.pages.affiliates.create', [
            'account' => null,
            'users' => $this->availableUsers(),
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            toastr()->error($validator->errors()->first(), ['title' => 'Validation Error!']);

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $payload = $this->validatedPayload($request);
        $payload['balance_pending'] = 0;
        $payload['balance_available'] = 0;
        $payload['balance_paid'] = 0;
        $payload['lifetime_sales'] = 0;

        $account = AffiliateAccount::create($payload);
        $this->syncRoleForAccount($account);

        toastr()->success('Affiliate account created successfully!');

        return redirect()->route('admin.affiliates.show', $account->id);
    }

    public function show(int $id)
    {
        $account = AffiliateAccount::with(['user.roles', 'discounts', 'commissions' => function ($query) {
            $query->latest()->limit(10);
        }])->findOrFail($id);

        $commission = $account->user
            ? $this->commissionResolver->resolveAccountDefault($account->user, $account)
            : null;

        return view('admin.pages.affiliates.show', compact('account', 'commission'));
    }

    public function edit(int $id)
    {
        $account = AffiliateAccount::with('user')->findOrFail($id);

        return view('admin.pages.affiliates.edit', [
            'account' => $account->load('discounts'),
            'users' => $this->availableUsers($account->user_id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $account = AffiliateAccount::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules($account->id));

        if ($validator->fails()) {
            toastr()->error($validator->errors()->first(), ['title' => 'Validation Error!']);

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $account->update($this->validatedPayload($request, lockUserId: true, existing: $account));
        $this->syncRoleForAccount($account->fresh());

        toastr()->success('Affiliate account updated successfully!');

        return redirect()->route('admin.affiliates.show', $account->id);
    }

    public function destroy(int $id)
    {
        $account = AffiliateAccount::with('user')->findOrFail($id);
        $user = $account->user;

        $account->delete();

        if ($user) {
            UserPermissions::syncAffiliateRole($user, false);
        }

        return response()->json(['success' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?int $accountId = null): array
    {
        return [
            'user_id' => [
                Rule::requiredIf(fn () => $accountId === null),
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('affiliate_accounts', 'user_id')->ignore($accountId),
            ],
            'slug' => [
                'required',
                'string',
                'max:64',
                'alpha_dash',
                Rule::unique('affiliate_accounts', 'slug')->ignore($accountId),
            ],
            'status' => [
                'required',
                Rule::in([
                    AffiliateAccount::STATUS_PENDING,
                    AffiliateAccount::STATUS_ACTIVE,
                    AffiliateAccount::STATUS_SUSPENDED,
                ]),
            ],
            'default_commission_type' => [
                'nullable',
                Rule::in([
                    AffiliateAccount::COMMISSION_PERCENTAGE,
                    AffiliateAccount::COMMISSION_FIXED_AMOUNT,
                ]),
            ],
            'default_commission_value' => ['nullable', 'numeric', 'min:0'],
            'referral_commission_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'referral_commission_max_orders' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'referral_commission_max_amount' => ['nullable', 'numeric', 'min:0'],
            'payout_method' => [
                'nullable',
                Rule::in([
                    AffiliateAccount::PAYOUT_STRIPE,
                    AffiliateAccount::PAYOUT_BANK,
                    AffiliateAccount::PAYOUT_ONCHAIN,
                    AffiliateAccount::PAYOUT_MANUAL,
                ]),
            ],
            'payout_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPayload(Request $request, bool $lockUserId = false, ?AffiliateAccount $existing = null): array
    {
        $slug = Str::lower(trim((string) $request->input('slug')));
        $defaults = AffiliateAccount::defaultReferralLimits();

        $payload = [
            'slug' => $slug,
            'status' => $request->input('status'),
            'default_commission_type' => $request->filled('default_commission_type')
                ? $request->input('default_commission_type')
                : null,
            'default_commission_value' => $request->filled('default_commission_value')
                ? $request->input('default_commission_value')
                : null,
            'referral_commission_months' => $request->filled('referral_commission_months')
                ? (int) $request->input('referral_commission_months')
                : (int) ($existing?->referral_commission_months ?? $defaults['referral_commission_months']),
            'referral_commission_max_orders' => $request->filled('referral_commission_max_orders')
                ? (int) $request->input('referral_commission_max_orders')
                : (int) ($existing?->referral_commission_max_orders ?? $defaults['referral_commission_max_orders']),
            'referral_commission_max_amount' => $request->filled('referral_commission_max_amount')
                ? (float) $request->input('referral_commission_max_amount')
                : (float) ($existing?->referral_commission_max_amount ?? $defaults['referral_commission_max_amount']),
            'payout_method' => $request->filled('payout_method')
                ? $request->input('payout_method')
                : null,
            'payout_details' => $request->filled('payout_notes')
                ? ['notes' => $request->input('payout_notes')]
                : null,
        ];

        if (! $lockUserId) {
            $payload['user_id'] = $request->integer('user_id');
        }

        return $payload;
    }

    private function syncRoleForAccount(AffiliateAccount $account): void
    {
        $user = $account->user ?? User::query()->find($account->user_id);

        if (! $user) {
            return;
        }

        UserPermissions::syncAffiliateRole($user, $account->status === AffiliateAccount::STATUS_ACTIVE);
    }

    /**
     * Users without an affiliate account (plus optional current owner on edit).
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function availableUsers(?int $includeUserId = null)
    {
        return User::query()
            ->where('active', true)
            ->where(function ($query) use ($includeUserId) {
                $query->whereDoesntHave('affiliateAccount');

                if ($includeUserId) {
                    $query->orWhere('id', $includeUserId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function commissionLabelHtml(AffiliateAccount $account): string
    {
        if (! $account->user) {
            return '—';
        }

        $resolved = $this->commissionResolver->resolveAccountDefault($account->user, $account);
        $fmt = fn (float $n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');

        if ($resolved['type'] === AffiliateCommission::TYPE_FIXED_AMOUNT) {
            return '<strong>$'.$fmt($resolved['rate']).'</strong>'
                .'<br><small class="text-muted">fixed per order</small>';
        }

        $html = '<strong>'.$fmt($resolved['rate']).'%</strong>';

        if ($resolved['role_bonus'] > 0) {
            $html .= '<br><small class="text-muted">'
                .$fmt($resolved['base_rate']).'% base + '.$fmt($resolved['role_bonus']).'% role'
                .'</small>';
        } elseif ($resolved['base_rate'] <= 0) {
            $html .= '<br><small class="text-muted">no default set</small>';
        }

        return $html;
    }
}
