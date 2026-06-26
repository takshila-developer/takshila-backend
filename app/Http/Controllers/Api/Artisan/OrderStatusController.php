<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Admin\OrderStatusController as AdminOrderStatusController;
use App\Http\Controllers\Concerns\AuthorizesArtisanOrderItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    use AuthorizesArtisanOrderItem;

    public function __construct(
        private readonly AdminOrderStatusController $admin,
    ) {}

    public function updateStatus(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->updateStatus($request, $orderItemId);
    }

    public function markAsShipped(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->markAsShipped($request, $orderItemId);
    }

    public function markAsCompleted(int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->markAsCompleted($orderItemId);
    }

    public function markAsProcessing(int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->markAsProcessing($orderItemId);
    }
}
