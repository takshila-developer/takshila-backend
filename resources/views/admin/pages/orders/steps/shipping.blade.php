<div class="step-body">
    @if ($isCompleted)
        <div class="alert alert-success">
            <i class="bx bx-check-circle me-2"></i> Order has been marked as shipped.
        </div>
    @endif

    @if ($order->tracking_number)
        <div class="alert alert-info">
            <strong>Tracking Number:</strong> {{ $order->tracking_number }}<br>
            <strong>Carrier:</strong> Takshila Express
        </div>
    @endif

    @if (!$isCompleted)
        <div class="mt-4 pt-3 border-top border-secondary">
            <h6 class="mb-3 text-white">Mark Order as Shipped</h6>
            <div class="mb-3">
                <label class="form-label">Tracking Number (Optional)</label>
                <input type="text" id="trackingNumberInput" class="form-control" placeholder="Enter tracking number"
                    value="{{ $order->tracking_number ?? '' }}">
            </div>
            <button type="button" class="btn btn-primary" onclick="markAsShipped()">
                <i class="bx bx-check me-1"></i> Mark as Shipped
            </button>
        </div>
    @else
        <div class="mt-3">
            <button type="button" class="btn btn-primary" onclick="updateOrderStatus('delivered')">
                <i class="bx bx-check me-1"></i> Mark as Delivered
            </button>
        </div>
    @endif
</div>

<script>
    function markAsShipped() {
        const trackingNumber = document.getElementById('trackingNumberInput').value;

        $.ajax({
            url: `/admin/orders/${orderId}/shipped`,
            method: 'POST',
            data: {
                tracking_number: trackingNumber,
                _token: csrfToken
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON || {};
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: response.message || 'Failed to mark as shipped'
                });
            }
        });
    }
</script>
