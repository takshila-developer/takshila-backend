<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class DiscountController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $discounts = Discount::query()
                ->with(['owner:id,name,email', 'creator:id,name'])
                ->latest('created_at');

            return DataTables::of($discounts)
                ->addColumn('kind_label', function (Discount $discount) {
                    $class = $discount->kind === Discount::KIND_AFFILIATE ? 'info' : 'primary';

                    return '<span class="badge bg-'.$class.'">'.e(ucfirst($discount->kind)).'</span>';
                })
                ->addColumn('owner_label', function (Discount $discount) {
                    if (! $discount->owner) {
                        return '—';
                    }

                    return e($discount->owner->name).'<br><small class="text-muted">'.e($discount->owner->email).'</small>';
                })
                ->addColumn('discount_label', function (Discount $discount) {
                    if ($discount->discount_type === Discount::TYPE_PERCENTAGE) {
                        return e(rtrim(rtrim(number_format((float) $discount->discount_value, 2), '0'), '.')).'%';
                    }

                    if ($discount->discount_type === Discount::TYPE_FREE_SHIPPING) {
                        return 'Free shipping';
                    }

                    return e(number_format((float) $discount->discount_value, 2));
                })
                ->addColumn('status_label', function (Discount $discount) {
                    $map = [
                        Discount::STATUS_ACTIVE => 'success',
                        Discount::STATUS_PAUSED => 'warning',
                        Discount::STATUS_EXPIRED => 'secondary',
                        Discount::STATUS_ARCHIVED => 'dark',
                    ];
                    $class = $map[$discount->status] ?? 'secondary';

                    return '<span class="badge bg-'.$class.'">'.e(ucfirst($discount->status)).'</span>';
                })
                ->editColumn('code', function (Discount $discount) {
                    return '<a href="'.route('admin.discounts.show', $discount->id).'" class="text-primary fw-medium">'.e($discount->code).'</a>';
                })
                ->editColumn('created_at', function (Discount $discount) {
                    return $discount->created_at ? $discount->created_at->format('Y-m-d H:i') : '—';
                })
                ->addColumn('action', function (Discount $discount) {
                    $items = '';

                    if (Auth::user()?->can('discounts.view')) {
                        $items .= '<a class="dropdown-item" href="'.route('admin.discounts.show', $discount->id).'">
                            <i class="mdi mdi-eye-outline mr-1"></i> View
                        </a>';
                    }

                    if (Auth::user()?->can('discounts.update')) {
                        $items .= '<a class="dropdown-item" href="'.route('admin.discounts.edit', $discount->id).'">
                            <i class="mdi mdi-pencil-outline mr-1"></i> Edit
                        </a>';
                    }

                    if (Auth::user()?->can('discounts.delete')) {
                        $items .= '<a class="dropdown-item delete-discount text-danger" href="javascript:void(0);" data-id="'.$discount->id.'">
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
                ->rawColumns(['code', 'kind_label', 'owner_label', 'status_label', 'action'])
                ->make(true);
        }

        return view('admin.pages.discounts.index');
    }

    public function create()
    {
        return view('admin.pages.discounts.create', [
            'discount' => null,
            'users' => $this->ownerUserOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            toastr()->error($validator->errors()->first(), ['title' => 'Validation Error!']);

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $this->validatedPayload($request);
        $data['created_by'] = Auth::id();
        $data['used_count'] = 0;

        Discount::create($data);

        toastr()->success('Discount created successfully!');

        return redirect()->route('admin.discounts.index');
    }

    public function show(int $id)
    {
        $discount = Discount::with(['owner', 'creator'])->findOrFail($id);

        return view('admin.pages.discounts.show', compact('discount'));
    }

    public function edit(int $id)
    {
        $discount = Discount::findOrFail($id);

        return view('admin.pages.discounts.edit', [
            'discount' => $discount,
            'users' => $this->ownerUserOptions(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $discount = Discount::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules($discount->id));

        if ($validator->fails()) {
            toastr()->error($validator->errors()->first(), ['title' => 'Validation Error!']);

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $discount->update($this->validatedPayload($request));

        toastr()->success('Discount updated successfully!');

        return redirect()->route('admin.discounts.index');
    }

    public function destroy(int $id)
    {
        $discount = Discount::findOrFail($id);
        $discount->delete();

        return response()->json(['success' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?int $discountId = null): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('discounts', 'code')->ignore($discountId)->whereNull('deleted_at'),
            ],
            'kind' => ['required', Rule::in([Discount::KIND_PROMO, Discount::KIND_AFFILIATE])],
            'owner_user_id' => [
                Rule::requiredIf(fn () => request('kind') === Discount::KIND_AFFILIATE),
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'name' => ['required', 'string', 'max:255'],
            'discount_type' => [
                'required',
                Rule::in([
                    Discount::TYPE_PERCENTAGE,
                    Discount::TYPE_FIXED_AMOUNT,
                    Discount::TYPE_FREE_SHIPPING,
                ]),
            ],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'scope' => [
                'required',
                Rule::in([
                    Discount::SCOPE_CHECKOUT,
                    Discount::SCOPE_SIGNUP,
                    Discount::SCOPE_BOTH,
                ]),
            ],
            'currency' => ['nullable', 'string', 'max:10'],
            'commission_type' => [
                'nullable',
                Rule::in(['percentage', 'fixed_amount']),
                Rule::requiredIf(fn () => request('kind') === Discount::KIND_AFFILIATE),
            ],
            'commission_value' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::requiredIf(fn () => request('kind') === Discount::KIND_AFFILIATE),
            ],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['required', 'integer', 'min:1'],
            'stackable' => ['required', 'in:0,1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => [
                'required',
                Rule::in([
                    Discount::STATUS_ACTIVE,
                    Discount::STATUS_PAUSED,
                    Discount::STATUS_EXPIRED,
                    Discount::STATUS_ARCHIVED,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPayload(Request $request): array
    {
        $kind = $request->input('kind');

        return [
            'code' => strtoupper(trim((string) $request->input('code'))),
            'kind' => $kind,
            'owner_user_id' => $kind === Discount::KIND_AFFILIATE
                ? $request->integer('owner_user_id')
                : null,
            'name' => $request->input('name'),
            'discount_type' => $request->input('discount_type'),
            'discount_value' => $request->input('discount_value'),
            'max_discount_amount' => $request->filled('max_discount_amount')
                ? $request->input('max_discount_amount')
                : null,
            'min_order_amount' => $request->filled('min_order_amount')
                ? $request->input('min_order_amount')
                : null,
            'scope' => $request->input('scope'),
            'currency' => $request->filled('currency') ? strtoupper($request->input('currency')) : null,
            'commission_type' => $kind === Discount::KIND_AFFILIATE
                ? $request->input('commission_type')
                : null,
            'commission_value' => $kind === Discount::KIND_AFFILIATE
                ? $request->input('commission_value')
                : null,
            'usage_limit' => $request->filled('usage_limit') ? $request->integer('usage_limit') : null,
            'per_user_limit' => $request->integer('per_user_limit', 1),
            'stackable' => $request->boolean('stackable'),
            'starts_at' => $request->filled('starts_at') ? $request->input('starts_at') : null,
            'expires_at' => $request->filled('expires_at') ? $request->input('expires_at') : null,
            'status' => $request->input('status'),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function ownerUserOptions()
    {
        return User::query()
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
