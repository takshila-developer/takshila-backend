<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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
        'gift_options',
        'gift_packaging_fee',
        'payment_status',
        'stripe_payment_id',
        'amount',
        'subtotal_amount',
        'discount_id',
        'discount_code',
        'discount_amount',
        'affiliate_user_id',
        'chain_network',
        'chain_status',
        'chain_tx_hash',
        'chain_block_number',
        'chain_customer_hash',
        'chain_order_data_hash',
        'chain_recorded_at',
        'nft_minted',
        'nft_token_id',
        'nft_token_uri',
        'nft_metadata_cid',
        'nft_image_cid',
        'nft_contract_address',
        'nft_tx_hash',
        'nft_minted_at',
        'share_token',
        'amplitude_device_id',
    ];

    protected $casts = [
        'customer_info' => 'array',
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'attachments' => 'array',
        'gift_options' => 'array',
        'gift_packaging_fee' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'chain_block_number' => 'integer',
        'chain_recorded_at' => 'datetime',
        'nft_minted' => 'boolean',
        'nft_minted_at' => 'datetime',

    ];

    protected static function booted(): void
    {
        // Nothing marks orders refunded yet; whatever does (Stripe webhook, admin) sends order_refunded.
        static::updated(function (Order $order) {
            if ($order->wasChanged('payment_status') && $order->payment_status === 'refunded') {
                app(\App\Services\Analytics\OrderAnalyticsService::class)->orderRefunded($order);
            }
        });
    }

    /**
     * Unguessable token for the public order-journey page. Created once and reused.
     */
    public function ensureShareToken(): string
    {
        if (is_string($this->share_token) && $this->share_token !== '') {
            return $this->share_token;
        }

        do {
            $token = Str::random(48);
        } while (static::withTrashed()->where('share_token', $token)->exists());

        $this->share_token = $token;
        $this->save();

        return $token;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function affiliateUser()
    {
        return $this->belongsTo(User::class, 'affiliate_user_id');
    }

    public function discountRedemptions()
    {
        return $this->hasMany(DiscountRedemption::class);
    }

    public function affiliateCommission()
    {
        return $this->hasOne(AffiliateCommission::class);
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

            if (strtolower((string) $status) === 'paid' && strtolower((string) $oldStatus) !== 'paid') {
                app(\App\Services\PlatformNotificationDispatcher::class)->orderBecamePaid($this->fresh(['user', 'items.product.user']));
            } else {
                app(\App\Services\PlatformNotificationDispatcher::class)->paymentStatusChanged($this, (string) $status);
            }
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

        $tracking = app(\App\Services\Order\OrderItemTrackingService::class);

        $this->items()->each(function (OrderItem $item) use ($newStatus, $tracking) {
            $tracking->initialize($item);
            $pipeline = \App\Services\Order\OrderTrackingPipeline::forOrderItem($item);
            if (! $pipeline->hasStage($newStatus)) {
                return;
            }

            $tracking->transitionToStage($item, $newStatus, $newStatus === 'delivered');
        });
    }

}
