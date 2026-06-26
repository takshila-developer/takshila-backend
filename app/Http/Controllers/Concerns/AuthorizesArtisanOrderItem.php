<?php

namespace App\Http\Controllers\Concerns;

use App\Models\OrderItem;
use Illuminate\Http\Exceptions\HttpResponseException;

trait AuthorizesArtisanOrderItem
{
    protected function artisanOrderItemQuery()
    {
        $userId = auth()->id();

        return OrderItem::query()
            ->whereHas('product', fn ($q) => $q->where('user_id', $userId));
    }

    protected function findArtisanOrderItem(int $orderItemId, array $with = []): OrderItem
    {
        $query = $this->artisanOrderItemQuery();

        if ($with !== []) {
            $query->with($with);
        }

        $item = $query->find($orderItemId);

        if (! $item) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Order item not found or you do not have access.',
            ], 403));
        }

        return $item;
    }
}
