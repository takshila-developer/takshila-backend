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
        @error('default_commission_value')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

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
