<div class="step-body">
    @if ($isCompleted)
        <div class="alert alert-success">
            <i class="bx bx-check-circle me-2"></i> Order has been marked as delivered.
        </div>
        <p class="text-white-50">This order has been completed. All stages have been finished.</p>
    @else
        <div class="alert alert-warning">
            <i class="bx bx-info-circle me-2"></i> Mark this order as delivered once the customer receives the product.
        </div>
        <div class="mt-4 pt-3 border-top border-secondary">
            <button type="button" class="btn btn-success btn-lg" onclick="markAsDelivered()">
                <i class="bx bx-check me-1"></i> Mark as Delivered
            </button>
            <small class="text-white-50 d-block mt-2">
                This will complete the order and mark all stages as finished.
            </small>
        </div>
    @endif
</div>

<script>
    function markAsDelivered() {
        if (!confirm('Are you sure you want to mark this order as delivered?')) {
            return;
        }

        $.ajax({
            url: `/admin/orders/${orderId}/completed`,
            method: 'POST',
            data: {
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
                    text: response.message || 'Failed to mark as delivered'
                });
            }
        });
    }
</script>
