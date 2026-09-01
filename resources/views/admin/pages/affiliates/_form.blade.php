@php
    $a = $account ?? null;
    $payoutNotes = old('payout_notes', data_get(optional($a)->payout_details, 'notes'));
@endphp

@if ($a)
    <div class="mb-3">
        <label class="form-label">User</label>
        <input type="text" class="form-control" value="{{ $a->user?->name }} ({{ $a->user?->email }})" disabled>
        <small class="text-muted">User cannot be changed after create. Delete and recreate to reassign.</small>
    </div>
@else
    <div class="mb-3">
        <label class="form-label">User <span class="text-danger">*</span></label>
        <select name="user_id" class="form-control" required>
            <option value="">Select user</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>
                    {{ $user->name }} ({{ $user->email }})
                </option>
            @endforeach
        </select>
        @error('user_id')<div class="text-danger">{{ $message }}</div>@enderror
        <small class="text-muted">Only users without an existing affiliate account are listed.</small>
    </div>
@endif

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Slug <span class="text-danger">*</span></label>
        <input type="text" name="slug" class="form-control" value="{{ old('slug', optional($a)->slug) }}" required maxlength="64" placeholder="john123">
        <small class="text-muted">Used in share link as <code>?ref=slug</code>. Letters, numbers, dashes, underscores.</small>
        @error('slug')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-control" required>
            @foreach(['pending' => 'Pending', 'active' => 'Active', 'suspended' => 'Suspended'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', optional($a)->status ?? 'pending') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <small class="text-muted">Active grants the affiliate web role for APIs.</small>
        @error('status')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Default commission type</label>
        <select name="default_commission_type" class="form-control">
            <option value="">Select</option>
            <option value="percentage" @selected(old('default_commission_type', optional($a)->default_commission_type) === 'percentage')>Percentage</option>
            <option value="fixed_amount" @selected(old('default_commission_type', optional($a)->default_commission_type) === 'fixed_amount')>Fixed amount</option>
        </select>
        @error('default_commission_type')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Default commission value</label>
        <input type="number" step="0.01" min="0" name="default_commission_value" class="form-control"
            value="{{ old('default_commission_value', optional($a)->default_commission_value) }}">
        <small class="text-muted">Affiliate earnings fallback when a code has no commission set. Buyer “off” % is on the discount code, not here.</small>
        @error('default_commission_value')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

@php
    $limitDefaults = \App\Models\AffiliateAccount::defaultReferralLimits();
@endphp
<div class="row">
    <div class="col-12 mb-2">
        <h6 class="text-dark mb-0">Referral commission limits</h6>
        <small class="text-muted">Per invitee caps for this affiliate. <code>0</code> = no limit for that rule. New accounts default from code config.</small>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Months after signup</label>
        <input type="number" step="1" min="0" max="120" name="referral_commission_months" class="form-control"
            value="{{ old('referral_commission_months', optional($a)->referral_commission_months ?? $limitDefaults['referral_commission_months']) }}">
        <small class="text-muted">e.g. 12 = first year only</small>
        @error('referral_commission_months')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Max paid orders</label>
        <input type="number" step="1" min="0" max="10000" name="referral_commission_max_orders" class="form-control"
            value="{{ old('referral_commission_max_orders', optional($a)->referral_commission_max_orders ?? $limitDefaults['referral_commission_max_orders']) }}">
        <small class="text-muted">e.g. 3 = first 3 paid orders</small>
        @error('referral_commission_max_orders')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Max commission ($)</label>
        <input type="number" step="0.01" min="0" name="referral_commission_max_amount" class="form-control"
            value="{{ old('referral_commission_max_amount', optional($a)->referral_commission_max_amount ?? $limitDefaults['referral_commission_max_amount']) }}">
        <small class="text-muted">Stop after this total $ from one invitee</small>
        @error('referral_commission_max_amount')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

@if ($a)
    @php
        $linkedDiscounts = $a->relationLoaded('discounts')
            ? $a->discounts
            : $a->discounts()->get(['id', 'code', 'discount_type', 'discount_value', 'commission_type', 'commission_value', 'status']);
    @endphp
    <div class="mb-3">
        <label class="form-label">Promo codes (buyer off %)</label>
        @if ($linkedDiscounts->isEmpty())
            <p class="text-muted mb-1 small">No affiliate discount codes yet.</p>
            @can('discounts.create')
                <a href="{{ route('admin.discounts.create') }}" class="small">Create a discount</a>
            @endcan
        @else
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-1">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Buyer off</th>
                            <th>Commission</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($linkedDiscounts as $discount)
                            <tr>
                                <td><code>{{ $discount->code }}</code></td>
                                <td>
                                    @if ($discount->discount_type === 'percentage')
                                        {{ number_format((float) $discount->discount_value, 2) }}%
                                    @elseif ($discount->discount_type === 'fixed_amount')
                                        ${{ number_format((float) $discount->discount_value, 2) }}
                                    @else
                                        {{ $discount->discount_type }}
                                    @endif
                                </td>
                                <td>
                                    @if ($discount->commission_value !== null)
                                        {{ number_format((float) $discount->commission_value, 2) }}
                                        {{ $discount->commission_type === 'fixed_amount' ? ' flat' : '%' }}
                                    @else
                                        <span class="text-muted">account default</span>
                                    @endif
                                </td>
                                <td>
                                    @can('discounts.update')
                                        <a href="{{ route('admin.discounts.edit', $discount->id) }}">Edit off / commission</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <small class="text-muted">Buyer “off” is <code>discount_value</code> on the discount. Edit it under Discounts.</small>
        @endif
    </div>
@endif

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Payout method</label>
        <select name="payout_method" class="form-control">
            <option value="">Select</option>
            @foreach(['stripe' => 'Stripe', 'bank' => 'Bank', 'onchain' => 'Onchain', 'manual' => 'Manual'] as $value => $label)
                <option value="{{ $value }}" @selected(old('payout_method', optional($a)->payout_method) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('payout_method')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Payout notes</label>
        <textarea name="payout_notes" class="form-control" rows="2" maxlength="1000">{{ $payoutNotes }}</textarea>
        @error('payout_notes')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>
