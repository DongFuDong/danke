<?php

declare(strict_types=1);

namespace App\Modules\Order\Controller\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Order\Application\Services\AdminOrderDetailService;
use App\Modules\Order\Application\Services\AdminOrderListService;
use App\Modules\Order\Application\Services\OrderAdminActionService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(
        private readonly AdminOrderListService $adminOrderListService,
        private readonly AdminOrderDetailService $adminOrderDetailService,
        private readonly OrderAdminActionService $orderAdminActionService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'order_no' => ['nullable', 'string', 'max:64'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'order_status' => ['nullable', 'string', 'max:64'],
            'payment_status' => ['nullable', 'string', Rule::in(['paid', 'pending', 'failed', 'unpaid'])],
            'time_field' => ['nullable', 'string', Rule::in(['created_at', 'use_start_at'])],
            'date_from' => ['nullable', 'string', 'max:32'],
            'date_to' => ['nullable', 'string', 'max:32'],
            'sort_by' => ['nullable', 'string', Rule::in(['created_at', 'use_start_at', 'order_amount', 'paid_amount'])],
            'sort_order' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
            'keyword' => ['nullable', 'string', 'max:64'],
            'order_type' => ['nullable', 'string', 'max:32'],
            'room_id' => ['nullable', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:32'],
            'exception_status' => ['nullable', 'string', 'max:32'],
        ])->validate();

        return ApiResponse::success($this->adminOrderListService->list($validated));
    }

    public function createExportJob(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'order_no' => ['nullable', 'string', 'max:64'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'order_status' => ['nullable', 'string', 'max:64'],
            'payment_status' => ['nullable', 'string', Rule::in(['paid', 'pending', 'failed', 'unpaid'])],
            'time_field' => ['nullable', 'string', Rule::in(['created_at', 'use_start_at'])],
            'date_from' => ['nullable', 'string', 'max:32'],
            'date_to' => ['nullable', 'string', 'max:32'],
            'sort_by' => ['nullable', 'string', Rule::in(['created_at', 'use_start_at', 'order_amount', 'paid_amount'])],
            'sort_order' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ])->validate();

        return ApiResponse::success(
            $this->adminOrderListService->createExportJob($validated),
            'order export job queued',
            201
        );
    }

    public function show(string $orderNo): JsonResponse
    {
        $result = $this->adminOrderDetailService->detail($orderNo);

        if (($result['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $result,
            );
        }

        return ApiResponse::success($result);
    }

    public function renewals(string $orderNo): JsonResponse
    {
        $result = $this->adminOrderDetailService->renewals($orderNo);

        if (($result['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $result,
            );
        }

        return ApiResponse::success($result);
    }

    public function refundRecords(string $orderNo): JsonResponse
    {
        $result = $this->adminOrderDetailService->refundRecords($orderNo);

        if (($result['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $result,
            );
        }

        return ApiResponse::success($result);
    }

    public function eventRecords(string $orderNo): JsonResponse
    {
        $detail = $this->adminOrderDetailService->eventRecords($orderNo);

        if (($detail['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $detail,
            );
        }

        return ApiResponse::success($detail);
    }

    public function deviceActions(string $orderNo): JsonResponse
    {
        $result = $this->adminOrderDetailService->deviceActions($orderNo);

        if (($result['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $result,
            );
        }

        return ApiResponse::success($result);
    }

    public function shareRecords(string $orderNo): JsonResponse
    {
        return ApiResponse::success([
            'order_no' => $orderNo,
            'items' => [],
        ]);
    }

    public function createRefund(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'callback_url' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
            'operator_type' => ['nullable', 'string', 'max:32'],
        ])->validate();

        $result = $this->orderAdminActionService->createRefund($orderNo, $validated + $request->all());

        return ApiResponse::success($result, 'order refund requested', 201);
    }

    public function markException(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'tag' => ['required', 'string', 'max:64'],
            'reason' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'operator_id' => ['required', 'integer', 'min:1'],
            'operator_type' => ['nullable', 'string', 'max:32'],
        ])->validate();

        $result = $this->orderAdminActionService->markException($orderNo, $validated + $request->all());

        return ApiResponse::success($result, 'order exception marked', 201);
    }
}
