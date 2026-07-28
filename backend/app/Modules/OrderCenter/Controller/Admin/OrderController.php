<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Controller\Admin;

use App\Http\Controllers\Controller;
use App\Modules\OrderCenter\Application\Services\OrderQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderQueryService $orderQueryService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->orderQueryService->listOrders($request->query())
        );
    }

    public function show(string $orderNo): JsonResponse
    {
        return response()->json(
            $this->orderQueryService->getOrderDetail($orderNo)
        );
    }

    public function renewals(string $orderNo): JsonResponse
    {
        return response()->json(
            $this->orderQueryService->listRenewalRecords($orderNo)
        );
    }

    public function refundRecords(string $orderNo): JsonResponse
    {
        return response()->json(
            $this->orderQueryService->listRefundRecords($orderNo)
        );
    }

    public function eventRecords(string $orderNo): JsonResponse
    {
        return response()->json(
            $this->orderQueryService->listEventRecords($orderNo)
        );
    }

    public function deviceActions(string $orderNo): JsonResponse
    {
        return response()->json(
            $this->orderQueryService->listDeviceActions($orderNo)
        );
    }

    public function shareRecords(string $orderNo): JsonResponse
    {
        return response()->json(
            $this->orderQueryService->listShareRecords($orderNo)
        );
    }
}
