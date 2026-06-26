<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Admin\OrderProductionStageController as AdminOrderProductionStageController;
use App\Http\Controllers\Admin\OrderSubmissionController as AdminOrderSubmissionController;
use App\Http\Controllers\Concerns\AuthorizesArtisanOrderItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderSubmissionController extends Controller
{
    use AuthorizesArtisanOrderItem;

    public function __construct(
        private readonly AdminOrderSubmissionController $admin,
    ) {}

    public function submitCad(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitCad($request, $orderItemId);
    }

    public function submitDiamondSourced(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitDiamondSourced($request, $orderItemId);
    }

    public function submitRingStatus(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitRingStatus($request, $orderItemId);
    }

    public function submitCertification(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitCertification($request, $orderItemId);
    }

    public function submitFinalProduct(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitFinalProduct($request, $orderItemId);
    }

    public function submitProductVerified(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitProductVerified($request, $orderItemId);
    }

    public function submitShipping(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitShipping($request, $orderItemId);
    }

    public function submitDelivered(Request $request, int $orderItemId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitDelivered($request, $orderItemId);
    }

    public function submitProductionStage(Request $request, int $orderItemId, int $orderStageId): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->submitProductionStage($request, $orderItemId, $orderStageId);
    }

    public function getSubmissions(int $orderItemId, string $stageType = 'cad'): JsonResponse
    {
        $this->findArtisanOrderItem($orderItemId);

        return $this->admin->getSubmissions($orderItemId, $stageType);
    }
}
