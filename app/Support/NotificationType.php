<?php

namespace App\Support;

use InvalidArgumentException;

class NotificationType
{
    public const CATEGORY_COMMUNITY = 'community';

    public const CATEGORY_ORDERS = 'orders';

    public const CATEGORY_ACCOUNT = 'account';

    public const POST_LIKED = 'post.liked';

    public const PRODUCT_LIKED = 'product.liked';

    public const POST_COMMENTED = 'post.commented';

    public const PRODUCT_COMMENTED = 'product.commented';

    public const POST_RATED = 'post.rated';

    public const PRODUCT_RATED = 'product.rated';

    public const ORDER_PURCHASED = 'order.purchased';

    public const ORDER_PAYMENT_STATUS = 'order.payment_status';

    public const ORDER_SUBMISSION_REVIEW = 'order.submission_review';

    public const ORDER_SUBMISSION_DECISION = 'order.submission_decision';

    public const ORDER_SHIPPED = 'order.shipped';

    public const ORDER_DELIVERED = 'order.delivered';

    public const ARTISAN_APPROVED = 'artisan.approved';

    public const ARTISAN_REJECTED = 'artisan.rejected';

    public const AFFILIATE_COMMISSION_PENDING = 'affiliate.commission_pending';

    public const AFFILIATE_COMMISSION_APPROVED = 'affiliate.commission_approved';

    public const AFFILIATE_COMMISSION_PAID = 'affiliate.commission_paid';

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            self::CATEGORY_COMMUNITY,
            self::CATEGORY_ORDERS,
            self::CATEGORY_ACCOUNT,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categoryMap(): array
    {
        return [
            self::POST_LIKED => self::CATEGORY_COMMUNITY,
            self::PRODUCT_LIKED => self::CATEGORY_COMMUNITY,
            self::POST_COMMENTED => self::CATEGORY_COMMUNITY,
            self::PRODUCT_COMMENTED => self::CATEGORY_COMMUNITY,
            self::POST_RATED => self::CATEGORY_COMMUNITY,
            self::PRODUCT_RATED => self::CATEGORY_COMMUNITY,
            self::ORDER_PURCHASED => self::CATEGORY_ORDERS,
            self::ORDER_PAYMENT_STATUS => self::CATEGORY_ORDERS,
            self::ORDER_SUBMISSION_REVIEW => self::CATEGORY_ORDERS,
            self::ORDER_SUBMISSION_DECISION => self::CATEGORY_ORDERS,
            self::ORDER_SHIPPED => self::CATEGORY_ORDERS,
            self::ORDER_DELIVERED => self::CATEGORY_ORDERS,
            self::ARTISAN_APPROVED => self::CATEGORY_ACCOUNT,
            self::ARTISAN_REJECTED => self::CATEGORY_ACCOUNT,
            self::AFFILIATE_COMMISSION_PENDING => self::CATEGORY_ACCOUNT,
            self::AFFILIATE_COMMISSION_APPROVED => self::CATEGORY_ACCOUNT,
            self::AFFILIATE_COMMISSION_PAID => self::CATEGORY_ACCOUNT,
        ];
    }

    public static function categoryFor(string $type): string
    {
        $category = self::categoryMap()[$type] ?? null;

        if ($category === null) {
            throw new InvalidArgumentException("Unsupported notification type: {$type}");
        }

        return $category;
    }

    public static function isCategory(string $category): bool
    {
        return in_array($category, self::categories(), true);
    }
}
