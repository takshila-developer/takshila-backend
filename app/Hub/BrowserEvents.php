<?php

namespace App\Hub;

use App\Models\DesignSession;
use App\Models\Product;

/**
 * Events the page may relay to the hub through our API (the hub key stays on the server), with
 * the properties the hub gets for each. The page sends its Amplitude properties; anything not
 * listed here is dropped. Sign-up, login, cart changes, payment, order, newsletter and contact events
 * are sent by the server where they happen, so the page can't send those.
 */
class BrowserEvents
{
    /** event => [hub property => page property] */
    private const EVENTS = [
        // Account, cart and checkout: sent for every signed-in visitor.
        'cart_viewed' => ['cart_value' => 'cart_value', 'item_count' => 'item_count'],
        'buy_now_clicked' => ['product_id' => 'product_id', 'price' => 'price'],
        'checkout_started' => ['cart_value' => 'value', 'item_count' => 'item_count'],
        'checkout_failed' => ['reason' => 'reason'],
        'order_payment_retry_clicked' => ['order_id' => 'order_id'],
        // Studio and browsing: the page relays these only after analytics cookies are accepted.
        'studio_opened' => [],
        'design_batch_generated' => ['design_id' => 'design_id', 'product_type' => 'product_type_slug'],
        'design_generation_failed' => ['design_id' => 'design_id', 'reason' => 'error_type'],
        'design_direction_chosen' => ['design_id' => 'design_id'],
        'design_version_created' => ['design_id' => 'design_id'],
        'design_finalize_started' => ['design_id' => 'design_id'],
        'community_design_customised' => ['product_id' => 'post_id', 'product_type' => 'product_type_slug'],
        'page_view' => ['path' => 'page_path'],
        'product_viewed' => ['product_id' => 'product_id', 'name' => 'product_name', 'price' => 'price'],
        'size_guide_opened' => ['product_id' => 'product_id'],
        'delivery_estimate_checked' => ['product_id' => 'product_id'],
        'price_breakdown_viewed' => ['product_id' => 'product_id'],
        'wishlist_item_added' => ['product_id' => 'product_id'],
        'wishlist_item_removed' => ['product_id' => 'product_id'],
        'referral_link_shared' => [],
        'faq_opened' => [],
        'process_stage_viewed' => [],
        'community_post_opened' => [],
        'user_followed' => [],
        'cad_review_opened' => [],
        'auth_prompt_shown' => ['reason' => 'reason', 'product_id' => 'product_id', 'design_id' => 'design_id'],
    ];

    /** What a signed-out visitor's page may relay (POST /hub/visitor-events). */
    private const GUEST_EVENTS = ['page_view', 'studio_opened', 'product_viewed', 'auth_prompt_shown'];

    /** Page values are short ids, names and paths. */
    private const MAX_STRING = 300;

    /** @var array<string, ?Product> */
    private array $products = [];

    /** @var array<string, ?DesignSession> */
    private array $designs = [];

    public static function allows(string $event): bool
    {
        return array_key_exists($event, self::EVENTS);
    }

    public static function allowsGuest(string $event): bool
    {
        return in_array($event, self::GUEST_EVENTS, true);
    }

    /**
     * The hub's properties for a relayed event, with product names and design titles filled in
     * ("Maya left “Arch ring” in the cart").
     *
     * @param  array<string, mixed>  $page
     * @return array<string, scalar>
     */
    public function properties(string $event, array $page): array
    {
        $properties = [];
        foreach (self::EVENTS[$event] ?? [] as $hubName => $pageName) {
            $value = $page[$pageName] ?? null;
            if (is_string($value)) {
                $value = mb_substr(trim($value), 0, self::MAX_STRING);
            }
            if (is_bool($value) || is_int($value) || is_float($value) || (is_string($value) && $value !== '')) {
                $properties[$hubName] = $value;
            }
        }

        if (isset($properties['product_id'])) {
            $product = $this->product((string) $properties['product_id']);
            $properties['name'] ??= $product?->name;
            if ($event === 'community_design_customised') {
                $properties['design_id'] = $product?->analyticsDesignId();
            }
        }

        if (isset($properties['design_id']) && str_starts_with($event, 'design_')) {
            $design = $this->design((string) $properties['design_id']);
            $properties['product_type'] ??= $design?->product_type_slug;
            if ($event === 'design_batch_generated') {
                $properties['title'] = $design?->title;
            }
        }

        return array_filter($properties, fn ($value) => $value !== null && $value !== '');
    }

    private function product(string $id): ?Product
    {
        if (! ctype_digit($id)) {
            return null;
        }
        if (! array_key_exists($id, $this->products)) {
            $this->products[$id] = Product::withTrashed()->find((int) $id, ['id', 'name']);
        }

        return $this->products[$id];
    }

    private function design(string $publicId): ?DesignSession
    {
        if (! array_key_exists($publicId, $this->designs)) {
            $this->designs[$publicId] = DesignSession::query()
                ->where('public_id', $publicId)
                ->first(['id', 'public_id', 'product_type_slug', 'title']);
        }

        return $this->designs[$publicId];
    }
}
