@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-4 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.discounts.index') }}">Discounts</a></li>
                        <li class="breadcrumb-item active">{{ $discount->code }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold py-2 mb-0 text-dark">Discount Detail</h4>
            </div>
            <div class="col-auto">
                <a href="{{ route('admin.discounts.index') }}" class="btn btn-outline-secondary me-2">Back</a>
                @can('discounts.update')
                    <a href="{{ route('admin.discounts.edit', $discount->id) }}" class="btn btn-primary">Edit</a>
                @endcan
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="text-dark mb-3">{{ $discount->name }}</h5>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge bg-{{ $discount->kind === 'affiliate' ? 'info' : 'primary' }}">{{ ucfirst($discount->kind) }}</span>
                            <span class="badge bg-secondary">{{ ucfirst($discount->status) }}</span>
                            <span class="badge bg-light text-dark">{{ ucfirst($discount->scope) }}</span>
                        </div>
                        <p class="mb-1"><strong>Code:</strong> {{ $discount->code }}</p>
                        <p class="mb-1"><strong>Discount:</strong>
                            @if ($discount->discount_type === 'percentage')
                                {{ rtrim(rtrim(number_format((float) $discount->discount_value, 2), '0'), '.') }}%
                            @elseif ($discount->discount_type === 'free_shipping')
                                Free shipping
                            @else
                                {{ number_format((float) $discount->discount_value, 2) }}
                                @if ($discount->currency) {{ $discount->currency }} @endif
                            @endif
                            <span class="text-muted">({{ str_replace('_', ' ', $discount->discount_type) }})</span>
                        </p>
                        <p class="mb-1"><strong>Max discount:</strong> {{ $discount->max_discount_amount !== null ? number_format((float) $discount->max_discount_amount, 2) : '—' }}</p>
                        <p class="mb-1"><strong>Min order:</strong> {{ $discount->min_order_amount !== null ? number_format((float) $discount->min_order_amount, 2) : '—' }}</p>
                        <p class="mb-1"><strong>Usage:</strong> {{ $discount->used_count }}{{ $discount->usage_limit ? ' / '.$discount->usage_limit : ' (unlimited)' }}</p>
                        <p class="mb-1"><strong>Per-user limit:</strong> {{ $discount->per_user_limit }}</p>
                        <p class="mb-0"><strong>Stackable:</strong> {{ $discount->stackable ? 'Yes' : 'No' }}</p>
                    </div>
                </div>

                @if ($discount->kind === 'affiliate')
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="text-dark mb-3">Affiliate commission</h6>
                            <p class="mb-1"><strong>Type:</strong> {{ $discount->commission_type ? str_replace('_', ' ', $discount->commission_type) : '—' }}</p>
                            <p class="mb-0"><strong>Value:</strong> {{ $discount->commission_value !== null ? number_format((float) $discount->commission_value, 2) : '—' }}</p>
                        </div>
                    </div>
                @endif
            </div>
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="text-dark mb-3">Ownership</h6>
                        <p class="mb-1"><strong>Owner:</strong>
                            @if ($discount->owner)
                                {{ $discount->owner->name }} ({{ $discount->owner->email }})
                            @else
                                —
                            @endif
                        </p>
                        <p class="mb-0"><strong>Created by:</strong>
                            {{ $discount->creator?->name ?? '—' }}
                        </p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <p class="mb-1"><strong>Starts:</strong> {{ $discount->starts_at?->format('M d, Y H:i') ?? '—' }}</p>
                        <p class="mb-1"><strong>Expires:</strong> {{ $discount->expires_at?->format('M d, Y H:i') ?? '—' }}</p>
                        <p class="mb-1"><strong>Created:</strong> {{ $discount->created_at?->format('M d, Y H:i') }}</p>
                        <p class="mb-0"><strong>Updated:</strong> {{ $discount->updated_at?->format('M d, Y H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
