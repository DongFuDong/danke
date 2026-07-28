<?php

declare(strict_types=1);

namespace App\Modules\Order\Controller\User;

use App\Http\Controllers\Controller;
use App\Modules\Device\Application\Services\DeviceMerchantUserService;
use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Shared\Support\ApiResponse;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderApplicationService $orderApplicationService,
        private readonly DeviceMerchantUserService $deviceMerchantUserService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->orderApplicationService->listOrders($request->query(), 'user')
        );
    }

    public function show(string $orderNo): JsonResponse
    {
        $result = $this->orderApplicationService->getOrderDetail($orderNo, 'user');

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
            $result = $this->orderApplicationService->createOrder($validated + $request->all());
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

    public function cancel(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'operator_type' => ['nullable', 'string', 'max:32'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:191'],
        ])->validate();

        try {
            $result = $this->orderApplicationService->cancelOrder($orderNo, $validated + [
                'operator_type' => $validated['operator_type'] ?? 'user',
            ]);
        } catch (\DomainException $exception) {
            $status = str_contains($exception->getMessage(), 'not found') ? 404 : 409;

            return ApiResponse::error(
                code: $status === 404 ? 140404 : 140921,
                message: 'order cancel rejected',
                status: $status,
                data: [
                    'reason' => $status === 404 ? 'order_not_found' : 'illegal_cancel',
                    'detail' => $exception->getMessage(),
                ],
            );
        }

        return ApiResponse::success($result, 'order cancelled');
    }

    public function renewals(string $orderNo): JsonResponse
    {
        return ApiResponse::success([
            'order_no' => $orderNo,
            'items' => [],
        ]);
    }

    public function createRenewal(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:720'],
            'channel' => ['nullable', 'string', 'in:wechat,balance,WECHAT,BALANCE'],
        ])->validate();

        $detail = $this->orderApplicationService->getOrderDetail($orderNo, 'user');

        if (($detail['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $detail,
            );
        }

        $basicInfo = is_array($detail['detail']['basic_info'] ?? null) ? $detail['detail']['basic_info'] : [];
        $status = strtoupper((string) ($basicInfo['status'] ?? $detail['detail']['status'] ?? ''));

        if ($status !== OrderStatus::IN_USE->value) {
            return ApiResponse::error(
                code: 140941,
                message: 'order status cannot renew',
                status: 409,
                data: [
                    'reason' => 'invalid_order_status',
                    'order_status' => $status,
                ],
            );
        }

        $durationMinutes = (int) $validated['duration_minutes'];
        $channel = strtolower((string) ($validated['channel'] ?? 'wechat'));
        $renewalNo = sprintf('RN%s%s', date('YmdHis'), substr(md5($orderNo . $durationMinutes . microtime(true)), 0, 6));
        $payableAmount = number_format(max(0, $durationMinutes / 60) * 30, 2, '.', '');

        return ApiResponse::success([
            'action' => 'create_order_renewal',
            'status' => 'pending_payment',
            'order_no' => $orderNo,
            'renewal_no' => $renewalNo,
            'resource_no' => $renewalNo,
            'resource_type' => 'order_renewal',
            'duration_minutes' => $durationMinutes,
            'channel' => $channel,
            'amounts' => [
                'payable_amount' => $payableAmount,
                'paid_amount' => '0.00',
                'currency' => 'CNY',
            ],
            'payment_intent' => [
                'scene' => 'order_renewal',
                'resource_type' => 'order_renewal',
                'resource_no' => $renewalNo,
                'order_no' => $orderNo,
                'channel' => $channel,
                'amount' => $payableAmount,
                'status' => 'pending',
            ],
        ], 'order renewal payment created');
    }

    public function refundRecords(string $orderNo): JsonResponse
    {
        return ApiResponse::success([
            'order_no' => $orderNo,
            'items' => [],
        ]);
    }

    public function eventRecords(string $orderNo): JsonResponse
    {
        $detail = $this->orderApplicationService->getOrderDetail($orderNo, 'user');

        if (($detail['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $detail,
            );
        }

        return ApiResponse::success([
            'order_no' => $orderNo,
            'items' => $detail['detail']['event_records'] ?? [],
        ]);
    }

    public function shareRecords(string $orderNo): JsonResponse
    {
        return ApiResponse::success([
            'order_no' => $orderNo,
            'items' => [],
        ]);
    }

    public function openDoor(string $orderNo, Request $request): JsonResponse
    {
        $detail = $this->orderApplicationService->getOrderDetail($orderNo, 'user');

        if (($detail['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 140404,
                message: 'order not found',
                status: 404,
                data: $detail,
            );
        }

        $basicInfo = is_array($detail['detail']['basic_info'] ?? null) ? $detail['detail']['basic_info'] : [];
        $status = (string) ($basicInfo['status'] ?? $detail['detail']['status'] ?? '');
        $startAt = isset($basicInfo['start_at']) && is_string($basicInfo['start_at']) && $basicInfo['start_at'] !== ''
            ? new DateTimeImmutable($basicInfo['start_at'])
            : null;

        if (! in_array($status, [OrderStatus::WAIT_USE->value, OrderStatus::IN_USE->value], true)) {
            return ApiResponse::error(
                code: 140931,
                message: 'order status cannot open door',
                status: 409,
                data: [
                    'reason' => 'invalid_order_status',
                    'order_status' => $status,
                ],
            );
        }

        if ($status === OrderStatus::WAIT_USE->value) {
            $now = new DateTimeImmutable();
            $arrivalWindowAt = $startAt?->modify('-30 minutes');

            if ($arrivalWindowAt !== null && $now < $arrivalWindowAt) {
                return ApiResponse::error(
                    code: 140930,
                    message: 'order cannot start before arrival window',
                    status: 409,
                    data: [
                        'reason' => 'before_arrival_window',
                        'start_at' => $startAt?->format('Y-m-d H:i:s'),
                        'arrival_window_at' => $arrivalWindowAt->format('Y-m-d H:i:s'),
                        'now' => $now->format('Y-m-d H:i:s'),
                    ],
                );
            }

            try {
                $this->orderApplicationService->startOrder($orderNo, [
                    'operator_type' => 'user',
                    'source' => 'user_order_open_door',
                    'reason' => 'arrival_or_early_arrival',
                ]);
            } catch (\DomainException $exception) {
                return ApiResponse::error(
                    code: 140932,
                    message: 'order start rejected',
                    status: 409,
                    data: [
                        'reason' => 'order_start_rejected',
                        'detail' => $exception->getMessage(),
                    ],
                );
            }
        }

        $result = $this->deviceMerchantUserService->openDoorByRoomOrDevice([
            'device_id' => $request->integer('device_id'),
            'store_id' => (int) ($basicInfo['store_id'] ?? 0),
            'room_id' => (int) ($basicInfo['room_id'] ?? 0),
            'order_no' => $orderNo,
            'door_number' => (int) $request->input('door_number', 1),
        ], 'user.order.open-door');

        return ApiResponse::success($result, 'door open command queued');
    }
}
