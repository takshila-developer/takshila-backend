<?php

namespace App\Services;

use App\Models\AffiliateCommission;
use App\Models\ArtisanApplication;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderSubmission;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Support\EngageableType;
use App\Support\NotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class PlatformNotificationDispatcher
{
    public function __construct(
        private readonly InAppNotificationService $notifications,
        private readonly ImageUrlService $images,
    ) {}

    public function engagementCreated(Model $engageable, User $actor, string $engagementType): void
    {
        $ownerId = (int) ($engageable->user_id ?? 0);
        if ($ownerId <= 0) {
            return;
        }

        $owner = User::query()->find($ownerId);
        if (! $owner) {
            return;
        }

        $label = EngageableType::labelFor($engageable);
        $name = $actor->name ?: 'Someone';
        $isPost = $label === EngageableType::POST;

        [$type, $text, $dedupeKey] = match ($engagementType) {
            'like' => [
                $isPost ? NotificationType::POST_LIKED : NotificationType::PRODUCT_LIKED,
                $isPost ? "{$name} liked your post." : "{$name} liked your design.",
                "like:{$label}:{$engageable->getKey()}:{$actor->id}",
            ],
            'comment' => [
                $isPost ? NotificationType::POST_COMMENTED : NotificationType::PRODUCT_COMMENTED,
                $isPost ? "{$name} commented on your post." : "{$name} commented on your design.",
                null,
            ],
            'rating' => [
                $isPost ? NotificationType::POST_RATED : NotificationType::PRODUCT_RATED,
                $isPost ? "{$name} rated your post." : "{$name} rated your design.",
                "rating:{$label}:{$engageable->getKey()}:{$actor->id}",
            ],
            default => [null, null, null],
        };

        if (! $type) {
            return;
        }

        $this->safe(function () use ($owner, $type, $text, $actor, $engageable, $label, $dedupeKey) {
            $this->notifications->send(
                $owner,
                $type,
                $text,
                $this->actorPayload($actor),
                $this->engageableLink($engageable),
                [
                    'engageable_type' => $label,
                    'engageable_id' => (int) $engageable->getKey(),
                ],
                $dedupeKey,
            );
        });
    }

    public function orderBecamePaid(Order $order): void
    {
        $this->paymentStatusChanged($order, 'paid');
        $this->orderPurchases($order);
    }

    public function paymentStatusChanged(Order $order, string $status): void
    {
        $status = strtolower(trim($status));
        if (! in_array($status, ['paid', 'processing', 'cancelled', 'failed', 'refunded'], true)) {
            return;
        }

        $buyer = $order->user_id ? User::query()->find($order->user_id) : null;
        if (! $buyer) {
            return;
        }

        $number = $order->order_number ?: (string) $order->id;

        $this->safe(function () use ($buyer, $order, $status, $number) {
            $this->notifications->send(
                $buyer,
                NotificationType::ORDER_PAYMENT_STATUS,
                "Your order {$number} is {$status}.",
                null,
                "/orders",
                [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'payment_status' => $status,
                ],
                "order.payment_status:{$order->id}:{$status}",
            );
        });
    }

    public function orderPurchases(Order $order): void
    {
        $order->loadMissing(['user', 'items.product.user']);
        $buyer = $order->user;

        foreach ($order->items as $item) {
            $product = $item->product;
            $artisan = $product?->user;
            if (! $artisan || ! $product?->user_id) {
                continue;
            }

            $buyerName = $buyer?->name ?: 'Someone';

            $this->safe(function () use ($artisan, $buyer, $buyerName, $item, $product, $order) {
                $this->notifications->send(
                    $artisan,
                    NotificationType::ORDER_PURCHASED,
                    "{$buyerName} ordered your design.",
                    $this->actorPayload($buyer),
                    "/portal/order-items/{$item->id}/view-details",
                    [
                        'order_id' => $order->id,
                        'order_item_id' => $item->id,
                        'product_id' => $product->id,
                        'order_number' => $order->order_number,
                    ],
                    "order.purchased:{$item->id}",
                );
            });
        }
    }

    public function submissionNeedsApproval(OrderSubmission $submission, OrderItem $orderItem): void
    {
        if ($submission->status !== 'under_review') {
            return;
        }

        $orderItem->loadMissing(['order.user', 'product']);
        $buyer = $orderItem->order?->user;
        if (! $buyer) {
            return;
        }

        $this->safe(function () use ($buyer, $submission, $orderItem) {
            $this->notifications->send(
                $buyer,
                NotificationType::ORDER_SUBMISSION_REVIEW,
                'Your design is ready for approval.',
                null,
                "/orders",
                [
                    'order_id' => $orderItem->order_id,
                    'order_item_id' => $orderItem->id,
                    'submission_id' => $submission->id,
                    'submission_type' => $submission->type,
                ],
                "order.submission_review:{$submission->id}",
            );
        });
    }

    public function submissionDecision(OrderSubmission $submission, OrderItem $orderItem, bool $approved): void
    {
        $orderItem->loadMissing(['order.user', 'product.user']);
        $artisan = $orderItem->product?->user;
        if (! $artisan) {
            return;
        }

        $buyer = $orderItem->order?->user;
        $buyerName = $buyer?->name ?: 'The buyer';
        $text = $approved
            ? "{$buyerName} approved your submission."
            : "{$buyerName} requested changes.";

        $this->safe(function () use ($artisan, $buyer, $text, $submission, $orderItem, $approved) {
            $this->notifications->send(
                $artisan,
                NotificationType::ORDER_SUBMISSION_DECISION,
                $text,
                $this->actorPayload($buyer),
                "/portal/order-items/{$orderItem->id}/manage",
                [
                    'order_id' => $orderItem->order_id,
                    'order_item_id' => $orderItem->id,
                    'submission_id' => $submission->id,
                    'decision' => $approved ? 'approved' : 'rejected',
                    'feedback' => $submission->feedback,
                ],
                "order.submission_decision:{$submission->id}",
            );
        });
    }

    public function orderItemShipped(OrderItem $orderItem, ?string $trackingNumber = null): void
    {
        $orderItem->loadMissing(['order.user']);
        $buyer = $orderItem->order?->user;
        if (! $buyer) {
            return;
        }

        $order = $orderItem->order;
        $number = $order->order_number ?: (string) $order->id;
        $tracking = $trackingNumber
            ?: (is_array($orderItem->tracking_info) ? ($orderItem->tracking_info['tracking_number'] ?? null) : null)
            ?: $order->tracking_number;

        $text = $tracking
            ? "Your order {$number} has shipped. Tracking: {$tracking}."
            : "Your order {$number} has shipped.";

        $this->safe(function () use ($buyer, $text, $orderItem, $order, $tracking) {
            $this->notifications->send(
                $buyer,
                NotificationType::ORDER_SHIPPED,
                $text,
                null,
                "/orders",
                [
                    'order_id' => $order->id,
                    'order_item_id' => $orderItem->id,
                    'tracking_number' => $tracking,
                ],
                "order.shipped:{$orderItem->id}",
            );
        });
    }

    public function orderItemDelivered(OrderItem $orderItem): void
    {
        $orderItem->loadMissing(['order.user']);
        $buyer = $orderItem->order?->user;
        if (! $buyer) {
            return;
        }

        $order = $orderItem->order;
        $number = $order->order_number ?: (string) $order->id;

        $this->safe(function () use ($buyer, $number, $orderItem, $order) {
            $this->notifications->send(
                $buyer,
                NotificationType::ORDER_DELIVERED,
                "Your order {$number} was delivered.",
                null,
                "/orders",
                [
                    'order_id' => $order->id,
                    'order_item_id' => $orderItem->id,
                ],
                "order.delivered:{$orderItem->id}",
            );
        });
    }

    public function artisanApplicationApproved(ArtisanApplication $application): void
    {
        $user = $application->user ?? User::query()->find($application->user_id);
        if (! $user) {
            return;
        }

        $this->safe(function () use ($user, $application) {
            $this->notifications->send(
                $user,
                NotificationType::ARTISAN_APPROVED,
                'Your artisan application was approved.',
                null,
                '/portal/dashboard',
                ['application_id' => $application->id],
                "artisan.approved:{$application->id}",
            );
        });
    }

    public function artisanApplicationRejected(ArtisanApplication $application, ?string $reason = null): void
    {
        $user = $application->user ?? User::query()->find($application->user_id);
        if (! $user) {
            return;
        }

        $this->safe(function () use ($user, $application, $reason) {
            $this->notifications->send(
                $user,
                NotificationType::ARTISAN_REJECTED,
                'Your artisan application was not approved.',
                null,
                '/portal/dashboard',
                [
                    'application_id' => $application->id,
                    'rejection_reason' => $reason ?: $application->rejection_reason,
                ],
                "artisan.rejected:{$application->id}",
            );
        });
    }

    public function affiliateCommissionCreated(AffiliateCommission $commission): void
    {
        $user = User::query()->find($commission->affiliate_user_id);
        if (! $user) {
            return;
        }

        $this->safe(function () use ($user, $commission) {
            $this->notifications->send(
                $user,
                NotificationType::AFFILIATE_COMMISSION_PENDING,
                'You earned a commission on an order.',
                null,
                '/earnings',
                [
                    'commission_id' => $commission->id,
                    'order_id' => $commission->order_id,
                    'amount' => (float) $commission->commission_amount,
                    'currency' => $commission->currency,
                ],
                "affiliate.commission_pending:{$commission->id}",
            );
        });
    }

    public function affiliateCommissionStatusChanged(AffiliateCommission $commission, string $status): void
    {
        $status = strtolower($status);
        $user = User::query()->find($commission->affiliate_user_id);
        if (! $user) {
            return;
        }

        $amount = number_format((float) $commission->commission_amount, 2);
        $currency = $commission->currency ?: 'USD';

        [$type, $text] = match ($status) {
            AffiliateCommission::STATUS_APPROVED => [
                NotificationType::AFFILIATE_COMMISSION_APPROVED,
                "Your commission of {$currency} {$amount} was approved.",
            ],
            AffiliateCommission::STATUS_PAID => [
                NotificationType::AFFILIATE_COMMISSION_PAID,
                "Your commission of {$currency} {$amount} was paid.",
            ],
            default => [null, null],
        };

        if (! $type) {
            return;
        }

        $this->safe(function () use ($user, $type, $text, $commission, $status) {
            $this->notifications->send(
                $user,
                $type,
                $text,
                null,
                '/earnings',
                [
                    'commission_id' => $commission->id,
                    'order_id' => $commission->order_id,
                    'amount' => (float) $commission->commission_amount,
                    'currency' => $commission->currency,
                    'status' => $status,
                ],
                "affiliate.commission_{$status}:{$commission->id}",
            );
        });
    }

    /**
     * @return array{id: int, name: string|null, username: string|null, avatar: string|null}|null
     */
    private function actorPayload(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => (int) $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'avatar' => $user->avatar ? $this->images->getImageUrl($user->avatar) : null,
        ];
    }

    private function engageableLink(Model $engageable): string
    {
        if ($engageable instanceof Product) {
            $slug = $engageable->slug ? "-{$engageable->slug}" : '';

            return "/product/{$engageable->id}{$slug}";
        }

        if ($engageable instanceof Post) {
            if ($engageable->product_id) {
                $product = $engageable->relationLoaded('product')
                    ? $engageable->product
                    : Product::query()->find($engageable->product_id);

                if ($product) {
                    return $this->engageableLink($product);
                }
            }

            return '/community';
        }

        return '/';
    }

    private function safe(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            Log::error('Failed to write platform notification', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
