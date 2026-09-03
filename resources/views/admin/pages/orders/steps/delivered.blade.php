@php
    $isCompleted = $isCompleted ?? ($step['is_completed'] ?? false);
    $canAccess = $canAccess ?? ($step['can_access'] ?? true);
    $trackingNumber = $tracking_number
        ?? ($tracking_info['tracking_number'] ?? null)
        ?? null;
@endphp
<div class="step-body">
    @if ($isCompleted)
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i> Order has been marked as delivered.
        </div>
    @endif

    @include('admin.pages.orders.partials.tracking-value', [
        'trackingValue' => $trackingNumber,
        'wrapperClass' => 'mb-3 text-dark',
    ])

    @if (!$isCompleted)
        <button type="button" class="btn btn-primary"
            onclick="markOrderAsDelivered()"
            {{ !$canAccess ? 'disabled' : '' }}>
            <i class="fas fa-check-double me-1"></i> Mark as Delivered
        </button>
    @endif
</div>
