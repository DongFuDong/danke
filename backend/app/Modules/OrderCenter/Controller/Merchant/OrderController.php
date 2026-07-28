<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Controller\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\OrderCenter\Application\Services\OrderQueryService;
use App\Shared\Support\ApiResponse;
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
        return ApiResponse::success(
            $this->orderQueryService->listOrders($request->query())
        );
    }

    public function show(string $orderNo): JsonResponse
    {
        return ApiResponse::success(
            $this->orderQueryService->getOrderDetail($orderNo)
        );
    }

    public function renewals(string $orderNo): JsonResponse
    {
        return ApiResponse::success(
            $this->orderQueryService->listRenewalRecords($orderNo)
        );
    }

    public function refundRecords(string $orderNo): JsonResponse
    {
        return ApiResponse::success(
            $this->orderQueryService->listRefundRecords($orderNo)
        );
    }

    public function eventRecords(string $orderNo): JsonResponse
    {
        return ApiResponse::success(
            $this->orderQueryService->listEventRecords($orderNo)
        );
    }

    public function shareRecords(string $orderNo): JsonResponse
    {
        return ApiResponse::success(
            $this->orderQueryService->listShareRecords($orderNo)
        );
    }
}
