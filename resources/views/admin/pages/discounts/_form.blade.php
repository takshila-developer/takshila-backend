@php
    $d = $discount ?? null;
    $oldKind = old('kind', optional($d)->kind ?? \App\Models\Discount::KIND_PROMO);
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Code <span class="text-danger">*</span></label>
        <input type="text" name="code" class="form-control text-uppercase" value="{{ old('code', optional($d)->code) }}" required maxlength="64">
        @error('code')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" value="{{ old('name', optional($d)->name) }}" required maxlength="255">
        @error('name')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Kind <span class="text-danger">*</span></label>
        <select name="kind" id="discount_kind" class="form-control" required>
            <option value="promo" @selected($oldKind === 'promo')>Promo</option>
            <option value="affiliate" @selected($oldKind === 'affiliate')>Affiliate</option>
        </select>
        <small class="text-muted d-block mt-1">Affiliate codes need an owner and commission fields below.</small>
        @error('kind')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Scope <span class="text-danger">*</span></label>
        <select name="scope" class="form-control" required>
            @foreach(['checkout' => 'Checkout', 'signup' => 'Signup', 'both' => 'Both'] as $value => $label)
                <option value="{{ $value }}" @selected(old('scope', optional($d)->scope ?? 'checkout') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('scope')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-control" required>
            @foreach(['active' => 'Active', 'paused' => 'Paused', 'expired' => 'Expired', 'archived' => 'Archived'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', optional($d)->status ?? 'active') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3 affiliate-only" style="{{ $oldKind === 'affiliate' ? '' : 'display:none;' }}">
    <label class="form-label">Owner user <span class="text-danger">*</span></label>
    <select name="owner_user_id" id="owner_user_id" class="form-control">
        <option value="">Select user</option>
        @foreach($users as $user)
            <option value="{{ $user->id }}" @selected((string) old('owner_user_id', optional($d)->owner_user_id) === (string) $user->id)>
                {{ $user->name }} ({{ $user->email }})
            </option>
        @endforeach
    </select>
    <small class="text-muted">Required for affiliate codes. Leave empty for promo codes.</small>
    @error('owner_user_id')<div class="text-danger">{{ $message }}</div>@enderror
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Discount type <span class="text-danger">*</span></label>
        <select name="discount_type" class="form-control" required>
            @foreach([
                'percentage' => 'Percentage',
                'fixed_amount' => 'Fixed amount',
                'free_shipping' => 'Free shipping',
            ] as $value => $label)
                <option value="{{ $value }}" @selected(old('discount_type', optional($d)->discount_type ?? 'percentage') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('discount_type')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Discount value <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" name="discount_value" class="form-control"
            value="{{ old('discount_value', optional($d)->discount_value ?? 0) }}" required>
        @error('discount_value')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Currency</label>
        <input type="text" name="currency" class="form-control text-uppercase" maxlength="10"
            value="{{ old('currency', optional($d)->currency) }}" placeholder="USD">
        @error('currency')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Max discount amount</label>
        <input type="number" step="0.01" min="0" name="max_discount_amount" class="form-control"
            value="{{ old('max_discount_amount', optional($d)->max_discount_amount) }}">
        @error('max_discount_amount')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Min order amount</label>
        <input type="number" step="0.01" min="0" name="min_order_amount" class="form-control"
            value="{{ old('min_order_amount', optional($d)->min_order_amount) }}">
        @error('min_order_amount')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row affiliate-only" style="{{ $oldKind === 'affiliate' ? '' : 'display:none;' }}">
    <div class="col-md-6 mb-3">
        <label class="form-label">Commission type <span class="text-danger">*</span></label>
        <select name="commission_type" class="form-control">
            <option value="">Select</option>
            <option value="percentage" @selected(old('commission_type', optional($d)->commission_type) === 'percentage')>Percentage</option>
            <option value="fixed_amount" @selected(old('commission_type', optional($d)->commission_type) === 'fixed_amount')>Fixed amount</option>
        </select>
        @error('commission_type')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Commission value <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" name="commission_value" class="form-control"
            value="{{ old('commission_value', optional($d)->commission_value) }}">
        @error('commission_value')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Usage limit</label>
        <input type="number" min="1" name="usage_limit" class="form-control"
            value="{{ old('usage_limit', optional($d)->usage_limit) }}" placeholder="Unlimited if empty">
        @error('usage_limit')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Per-user limit <span class="text-danger">*</span></label>
        <input type="number" min="1" name="per_user_limit" class="form-control"
            value="{{ old('per_user_limit', optional($d)->per_user_limit ?? 1) }}" required>
        @error('per_user_limit')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Stackable <span class="text-danger">*</span></label>
        @php
            $oldStackable = old('stackable', optional($d)->stackable);
            $isStackable = $oldStackable === true || $oldStackable === 1 || $oldStackable === '1';
        @endphp
        <select name="stackable" id="stackable" class="form-control" required>
            <option value="0" @selected(! $isStackable)>No</option>
            <option value="1" @selected($isStackable)>Yes</option>
        </select>
        @error('stackable')<div class="text-danger">{{ $message }}</div>@enderror
        <small class="text-muted d-block mt-1">Can be used with another discount on the same order.</small>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Starts at</label>
        <input type="datetime-local" name="starts_at" class="form-control"
            value="{{ old('starts_at', isset($d) && $d->starts_at ? $d->starts_at->format('Y-m-d\TH:i') : '') }}">
        @error('starts_at')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Expires at</label>
        <input type="datetime-local" name="expires_at" class="form-control"
            value="{{ old('expires_at', isset($d) && $d->expires_at ? $d->expires_at->format('Y-m-d\TH:i') : '') }}">
        @error('expires_at')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>
