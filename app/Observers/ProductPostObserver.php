<?php

namespace App\Observers;

use App\Models\Post;
use App\Models\Product;

class ProductPostObserver
{
    public function deleted(Product $product): void
    {
        Post::query()
            ->where('product_id', $product->id)
            ->update(['is_published' => false, 'is_active' => false]);
    }
}
