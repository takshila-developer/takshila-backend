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
        'customer_info',
        'order_number',
        'shipping_address',
        'billing_address',
        'attachments',
        'additional_details',
        'payment_status',
        'stripe_payment_id',
        'amount',
    ];

    protected $casts = [
        'customer_info' => 'array',
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'attachments' => 'array',

    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function product()
    {
        return $this->hasOneThrough(
            Product::class,
            OrderItem::class,
            'order_id',    // FK on order_items referencing orders
            'id',          // PK on products
            'id',          // PK on orders
            'product_id'   // FK on order_items referencing products
        )->withTrashed();
    }

    public function products()
    {
        return $this->hasManyThrough(
            Product::class,
            OrderItem::class,
            'order_id',    // FK on order_items referencing orders
            'id',          // PK on products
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
        return $this->hasManyThrough(
            OrderStage::class,
            OrderItem::class,
            'order_id',      // FK on order_items referencing orders
            'order_item_id', // FK on order_stages referencing order_items
            'id',            // PK on orders
            'id'             // PK on order_items
        );
    }

    public function submissions()
    {
        return $this->hasManyThrough(
            OrderSubmission::class,
            OrderItem::class,
            'order_id',
            'order_item_id',
            'id',
            'id'
        );
    }

    public function updateOrderStatus($newStatus)
    {
        if ($newStatus === 'order_placed') {
            app(\App\Services\Order\OrderItemTrackingService::class)->initializeOrder($this);

            return;
        }

        $now = now();

        $this->orderStages()
            ->where('is_active', true)
            ->update([
                'completed_at' => $now,
                'is_active' => false,
            ]);

        $this->items()->each(function (OrderItem $item) use ($newStatus, $now) {
            $pipeline = \App\Services\Order\OrderTrackingPipeline::forOrderItem($item);
            if (! $pipeline->hasStage($newStatus)) {
                return;
            }

            $item->stages()->create([
                'stage' => $newStatus,
                'status' => 'in_progress',
                'started_at' => $now,
                'is_active' => true,
            ]);
        });
    }

}
