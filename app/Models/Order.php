<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\OrderMail;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'product_id',
        'customer_info',
        'order_info',
        'shipping_address',
        'billing_address',
        'attachments',
        'additional_details',
        'payment_status',
        'stripe_payment_id',
        'amount',
        'order_number',
        'commission',
        'royalties',
        'tracking_number',
        'tracking_info',
    ];

    protected $casts = [
        'customer_info' => 'array',
        'order_info' => 'array',
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'attachments' => 'array',
        'tracking_info' => 'array',
        'commission' => 'decimal:2',
        'royalties' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->hasManyThrough(
            Product::class,
            OrderItem::class,
            'order_id',    // FK on order_items referencing orders
            'id' ,          // PK on products
            'id',          // PK on orders
            'product_id'   // FK on order_items referencing products
        )->withTrashed();
    }

    /**
     * Update order status and send notification email
     */
    public function updateStatus($status, $trackingNumber = null)
    {
        $oldStatus = $this->payment_status;

        $this->update([
            'payment_status' => $status,
            'tracking_number' => $trackingNumber
        ]);

        // Send status update email if status changed
        if ($oldStatus !== $status) {
            $this->sendStatusUpdateEmail();
        }
    }

    /**
     * Send status update email to customer
     */
    public function sendStatusUpdateEmail()
    {
        try {
            $customerInfo = $this->customer_info ?? [];
            $customerEmail = $customerInfo['email'] ?? null;

            if ($customerEmail) {
                Mail::to($customerEmail)->send(new OrderMail($this, 'status_update', $customerInfo));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send order status update email', [
                'order_id' => $this->id,
                'status' => $this->payment_status,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Mark order as processing
     */
    public function markAsProcessing()
    {
        $this->updateStatus('processing');
    }

    /**
     * Mark order as shipped
     */
    public function markAsShipped($trackingNumber = null)
    {
        $this->updateStatus('shipped', $trackingNumber);
    }

    /**
     * Mark order as completed
     */
    public function markAsCompleted()
    {
        $this->updateStatus('completed');
    }

    /**
     * Mark order as cancelled
     */
    public function markAsCancelled()
    {
        $this->updateStatus('cancelled');
    }

    public function orderStages()
    {
        return $this->hasMany(OrderStage::class);
    }

    public function submissions()
    {
        return $this->hasMany(OrderSubmission::class);
    }

    public function updateOrderStatus($newStatus)
    {
        $now = now();

        // End the current stage
        $this->orderStages()
            ->where('is_active', true)
            ->update([
                'completed_at' => $now,
                'is_active' => false,
            ]);

        // Create a new stage
        $this->orderStages()->create([
            'stage' => $newStatus,
            'status' => 'in_progress',
            'started_at' => $now,
            'is_active' => true,
        ]);
    }

}
