<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Controller\User;

use App\Http\Controllers\Controller;
use App\Modules\OrderCenter\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Application\Services\OrderQueryService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderApplicationService $orderApplicationService,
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
        $result = $this->orderQueryService->getOrderDetail($orderNo);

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

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'room_id' => ['required', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'member_id' => ['nullable', 'integer', 'min:1'],
            'merchant_id' => ['nullable', 'integer', 'min:1'],
            'order_no' => ['nullable', 'string', 'max:64'],
            'reservation_no' => ['nullable', 'string', 'max:64'],
            'source_no' => ['nullable', 'string', 'max:64'],
            'source_channel' => ['nullable', 'string', 'max:32'],
            'channel' => ['nullable', 'string', 'max:32'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'lock_no' => ['nullable', 'string', 'max:64'],
            'lock_token' => ['required', 'string', 'max:64'],
            'time_range' => ['required', 'array'],
            'time_range.start_at' => ['required', 'date'],
            'time_range.end_at' => ['required', 'date'],
            'price_snapshot' => ['nullable', 'array'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
        ])->validate();

        try {
            $result = $this->orderApplicationService->createBookingOrder($validated + $request->all());
        } catch (\InvalidArgumentException $exception) {
            return ApiResponse::error(
                code: 140920,
                message: 'booking order payload invalid',
                status: 422,
                data: [
                    'reason' => 'invalid_payload',
                    'detail' => $exception->getMessage(),
                ],
            );
        } catch (\DomainException $exception) {
            $detail = $exception->getMessage();
            $code = str_contains($detail, 'expired')
                ? 140912
                : 140911;

            return ApiResponse::error(
                code: $code,
                message: 'booking lock invalid',
                status: 409,
                data: [
                    'reason' => str_contains($detail, 'expired') ? 'lock_expired' : 'lock_invalid',
                    'detail' => $detail,
                ],
            );
        }

        $statusCode = ($result['status'] ?? null) === 'replayed' ? 200 : 201;
        $message = ($result['status'] ?? null) === 'replayed'
            ? 'booking order replayed'
            : 'booking order created';

        return ApiResponse::success($result, $message, $statusCode);
    }
}
