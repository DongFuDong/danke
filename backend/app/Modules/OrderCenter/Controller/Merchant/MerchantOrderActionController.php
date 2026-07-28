<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Controller\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingCenter;
use App\Modules\Device\Application\Services\DeviceCommandService;
use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Application\Services\OrderQueryService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MerchantOrderActionController extends Controller
{
    public function __construct(
        private readonly OrderApplicationService $orderApplicationService,
        private readonly OrderQueryService $orderQueryService,
        private readonly DeviceCommandService $deviceCommandService,
        private readonly BookingCenter $bookingCenter,
    ) {
    }

    public function manualStart(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'order_no' => ['nullable', 'string'],
            'room_id' => ['nullable', 'integer'],
            'store_id' => ['nullable', 'integer'],
            'remark' => ['nullable', 'string'],
        ])->validate();

        $orderNo = $this->resolveOrderNo(
            $validated['order_no'] ?? null,
            $validated['room_id'] ?? null,
            $validated['store_id'] ?? null,
        );

        $result = $this->orderApplicationService->startOrder($orderNo, $this->buildContext($request, [
            'remark' => $validated['remark'] ?? 'merchant_manual_start',
            'source' => 'merchant_manual_start',
        ]));

        return ApiResponse::success($this->buildActionPayload($orderNo, $result), 'order started');
    }

    public function renew(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'duration_seconds' => ['nullable', 'integer', 'min:60'],
            'play_time' => ['nullable', 'integer', 'min:60'],
            'remark' => ['nullable', 'string'],
        ])->validate();

        $result = [
            'action' => 'renew_order',
            'status' => 'accepted',
            'order_no' => $orderNo,
            'duration_minutes' => (int) ($validated['duration_minutes'] ?? max(1, (int) floor(((int) ($validated['duration_seconds'] ?? $validated['play_time'] ?? 0)) / 60))),
            'remark' => $validated['remark'] ?? 'merchant_order_renew',
        ];

        return ApiResponse::success($this->buildActionPayload($orderNo, $result), 'renew action accepted');
    }

    public function finish(string $orderNo, Request $request): JsonResponse
    {
        $context = $this->buildContext($request, [
            'remark' => (string) $request->input('remark', 'merchant_order_finish'),
            'source' => 'merchant_finish_order',
        ]);

        $detail = $this->orderQueryService->getOrderDetail($orderNo);
        $orderDetail = is_array($detail['detail'] ?? null) ? $detail['detail'] : [];
        $basicInfo = is_array($orderDetail['basic_info'] ?? null) ? $orderDetail['basic_info'] : [];
        $status = strtoupper((string) ($orderDetail['status'] ?? $basicInfo['status'] ?? ''));

        if ($status === 'IN_USE') {
            $this->orderApplicationService->confirmFinish($orderNo, $context + [
                'source' => 'merchant_confirm_finish',
            ]);
            $status = 'WAIT_FINAL_PAYMENT';
        }

        if (! in_array($status, ['WAIT_FINAL_PAYMENT', 'COMPLETING', 'COMPLETED'], true)) {
            return ApiResponse::error(
                code: 140921,
                message: 'order finish rejected',
                status: 409,
                data: [
                    'order_no' => $orderNo,
                    'current_status' => $status,
                ],
            );
        }

        $result = $status === 'COMPLETED'
            ? [
                'action' => 'complete_order',
                'status' => 'replayed',
                'message' => 'order already completed',
            ]
            : $this->orderApplicationService->completeOrder($orderNo, $context);

        return ApiResponse::success($this->buildActionPayload($orderNo, $result), 'order completed');
    }

    public function openDoor(string $orderNo, Request $request): JsonResponse
    {
        $order = $this->orderQueryService->getOrderDetail($orderNo);
        $detail = is_array($order['detail'] ?? null) ? $order['detail'] : [];
        $basicInfo = is_array($detail['basic_info'] ?? null) ? $detail['basic_info'] : [];

        $deviceId = $request->integer('device_id');
        if ($deviceId <= 0) {
            $deviceId = $this->resolveDoorDeviceId(
                (int) ($basicInfo['room_id'] ?? 0),
                (int) ($basicInfo['store_id'] ?? 0),
            );
        }

        if ($deviceId <= 0) {
            return ApiResponse::error(140404, 'door device not found', 404);
        }

        $command = $this->deviceCommandService->createOpenDoorCommand(
            deviceId: $deviceId,
            businessPayload: [
                'trigger' => 'merchant_order_open_door',
                'order_no' => $orderNo,
            ],
            idempotencyKey: 'merchant-open-door-' . $orderNo . '-' . $deviceId,
            storeId: (int) ($basicInfo['store_id'] ?? 0),
            roomId: (int) ($basicInfo['room_id'] ?? 0),
            orderNo: $orderNo,
            requestSource: 'merchant.order.open-door',
        );

        return ApiResponse::success([
            'order_no' => $orderNo,
            'device_command' => [
                'command_no' => $command->commandNo,
                'command_type' => $command->commandType,
                'status' => $command->status->value,
                'device_id' => $command->deviceId,
            ],
        ], 'door open command queued');
    }

    public function changeRoom(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'target_room_id' => ['nullable', 'integer', 'min:1'],
            'room_id' => ['nullable', 'integer', 'min:1'],
            'remark' => ['nullable', 'string'],
        ])->validate();

        $targetRoomId = (int) ($validated['target_room_id'] ?? $validated['room_id'] ?? 0);
        if ($targetRoomId <= 0) {
            return ApiResponse::validation([
                'target_room_id' => ['target_room_id is required.'],
            ]);
        }

        return ApiResponse::success([
            'action' => 'change_room',
            'status' => 'accepted',
            'order_no' => $orderNo,
            'target_room_id' => $targetRoomId,
            'remark' => $validated['remark'] ?? 'merchant_order_change_room',
            'order' => $this->extractOrderSummary($orderNo),
        ], 'room change action accepted');
    }

    public function cancelReservation(string $orderNo, Request $request): JsonResponse
    {
        $detail = $this->orderQueryService->getOrderDetail($orderNo);
        $basicInfo = is_array($detail['detail']['basic_info'] ?? null) ? $detail['detail']['basic_info'] : [];
        $reservationNo = trim((string) (
            $request->input('reservation_no')
            ?? $basicInfo['reservation_no']
            ?? ''
        ));
        $prebookId = (string) ($request->input('prebook_id') ?? $request->input('p_id') ?? $basicInfo['prebook_id'] ?? '');

        if ($reservationNo === '' && $prebookId === '') {
            return ApiResponse::error(140404, 'reservation not found for order', 404);
        }

        $payload = $request->all();
        if ($prebookId !== '' && ! isset($payload['prebook_id'])) {
            $payload['prebook_id'] = $prebookId;
        }
        if ($prebookId !== '' && ! isset($payload['p_id'])) {
            $payload['p_id'] = $prebookId;
        }

        return ApiResponse::success(
            $this->bookingCenter->cancelReservation($reservationNo !== '' ? $reservationNo : $prebookId, $payload),
            'reservation cancelled'
        );
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function buildContext(Request $request, array $extra = []): array
    {
        return array_merge([
            'operator_type' => 'merchant',
            'operator_id' => 1001,
            'store_id' => $request->integer('store_id') ?: ($request->header('X-Store-Id') ? (int) $request->header('X-Store-Id') : null),
        ], $extra);
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function buildActionPayload(string $orderNo, array $result): array
    {
        return array_merge($result, [
            'order_no' => $orderNo,
            'order' => $this->extractOrderSummary($orderNo),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractOrderSummary(string $orderNo): array
    {
        $detail = $this->orderQueryService->getOrderDetail($orderNo);
        return is_array($detail['detail'] ?? null) ? $detail['detail'] : [];
    }

    private function resolveOrderNo(?string $orderNo, ?int $roomId, ?int $storeId): string
    {
        $normalized = trim((string) $orderNo);
        if ($normalized !== '') {
            return $normalized;
        }

        $query = DB::table('orders')
            ->where('status', 'WAIT_USE');

        if ($roomId !== null && $roomId > 0) {
            $query->where('room_id', $roomId);
        }

        if ($storeId !== null && $storeId > 0) {
            $query->where('store_id', $storeId);
        }

        $row = $query->orderByDesc('id')->first();
        if ($row === null) {
            throw new \DomainException('No wait_use order found for manual start.');
        }

        return (string) $row->order_no;
    }

    private function resolveDoorDeviceId(int $roomId, int $storeId): int
    {
        if ($roomId > 0) {
            $deviceId = DB::table('device_binds')
                ->join('devices', 'devices.id', '=', 'device_binds.device_id')
                ->where('device_binds.room_id', $roomId)
                ->where('device_binds.active_flag', 1)
                ->whereIn('devices.device_type_code', ['door_lock', 'access_control', 'lock'])
                ->orderBy('devices.id')
                ->value('devices.id');

            if (is_numeric($deviceId)) {
                return (int) $deviceId;
            }
        }

        if ($storeId > 0) {
            $deviceId = DB::table('devices')
                ->where('store_id', $storeId)
                ->whereIn('device_type_code', ['door_lock', 'access_control', 'lock'])
                ->orderBy('id')
                ->value('id');

            if (is_numeric($deviceId)) {
                return (int) $deviceId;
            }
        }

        if (app()->environment('local')) {
            return 900001;
        }

        return 0;
    }
}
