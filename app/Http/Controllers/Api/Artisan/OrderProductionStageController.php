<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Admin\OrderProductionStageController as AdminOrderProductionStageController;
use App\Http\Controllers\Concerns\AuthorizesArtisanOrderItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderProductionStageController extends Controller
{
    use AuthorizesArtisanOrderItem;

    public function __construct(
        private readonly AdminOrderProductionStageController $admin,
    ) {}

    public function store(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->store($request, $orderItemId);
    }

    public function completeHub(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->completeHub($request, $orderItemId);
    }
}
