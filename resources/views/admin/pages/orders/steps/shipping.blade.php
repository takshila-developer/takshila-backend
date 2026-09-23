@php
    $isCompleted = $isCompleted ?? ($step['is_completed'] ?? false);
    $canAccess = $canAccess ?? ($step['can_access'] ?? true);
    $existing = $submissions['shipping'] ?? collect();
    $trackingNumber = $tracking_number
        ?? ($tracking_info['tracking_number'] ?? null)
        ?? null;
@endphp
<div class="step-body">
    @if ($isCompleted)
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i> Shipping has been submitted.
        </div>
    @endif

    @include('admin.pages.orders.partials.tracking-value', [
        'trackingValue' => $trackingNumber,
        'wrapperClass' => 'mb-3 text-dark',
    ])

    @if ($existing->count() > 0)
        @foreach ($existing as $submission)
            <div class="submission-item mb-3 p-3 border rounded bg-light">
                @if (!empty($submission['version']))
                    <div class="d-flex justify-content-between mb-2">
                        <strong class="text-dark">Version {{ $submission['version'] }}</strong>
                        @if (!empty($submission['submitted_at']))
                            <small class="text-muted">Submitted: {{ $submission['submitted_at'] }}</small>
                        @endif
                    </div>
                @endif
                @include('admin.pages.orders.partials.tracking-value', [
                    'trackingValue' => $trackingNumber,
                    'wrapperClass' => 'mb-1 text-dark',
                ])
                @if (!empty($submission['notes']))
                    <p class="mb-0 text-dark"><strong>Notes:</strong> {{ $submission['notes'] }}</p>
                @endif
            </div>
        @endforeach
    @endif

    @if (!$isCompleted)
        <div class="mt-4 pt-3 border-top border-secondary">
            <h6 class="mb-3 text-dark">Submit Shipping</h6>
            <div class="mb-3">
                <label class="form-label">Tracking ID/Link <span class="text-danger">*</span></label>
                <input type="text" id="shippingTrackingInput" class="form-control"
                    placeholder="Enter tracking ID or tracking link"
                    required
                    {{ !$canAccess ? 'disabled' : '' }}>
                <small class="text-muted">Required. Paste a courier tracking ID or a full tracking URL.</small>
            </div>
            <div class="mb-3">
                <label class="form-label">Notes (Optional)</label>
                <textarea id="shippingTextInput" class="form-control" rows="4"
                    placeholder="Add notes for the customer..."
                    {{ !$canAccess ? 'disabled' : '' }}></textarea>
            </div>
            <button type="button" id="submitShippingBtn" class="btn btn-primary"
                onclick="submitShippingStage()"
                {{ !$canAccess ? 'disabled' : '' }}>
                <i class="fas fa-truck me-1"></i> Submit Shipping
            </button>
        </div>
    @endif
</div>
