<?php

declare(strict_types=1);

namespace App\Modules\MerchantOps\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Room\Application\Services\AdminRoomService;
use App\Modules\StoreCenter\Application\Services\StoreApplicationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantRoomOpsController extends Controller
{
    public function __construct(
        private readonly StoreApplicationService $storeApplicationService,
        private readonly AdminRoomService $adminRoomService,
    ) {
    }

    public function show(int $roomId): JsonResponse
    {
        $room = $this->adminRoomService->show($roomId);
        $currentState = is_array($room['current_state'] ?? null) ? $room['current_state'] : [];
        $roomType = is_array($room['room_type'] ?? null) ? $room['room_type'] : [];
        $summary = $this->findMerchantRoomSummary($roomId, (int) ($room['store_id'] ?? 0));

        return ApiResponse::success([
            'id' => $room['id'],
            'room_id' => $room['id'],
            'carport_id' => $room['legacy_carport_id'] ?? $room['id'],
            'room_name' => $room['name'],
            'carport_name' => $room['name'],
            'category_name' => $roomType['name'] ?? 'Default Room Type',
            'cate_name' => $roomType['name'] ?? 'Default Room Type',
            'room_type' => $roomType['business_type'] ?? 'general',
            'business_type' => $roomType['business_type'] ?? 'general',
            'room_state' => strtolower((string) ($currentState['status'] ?? 'IDLE')),
            'status' => (string) ($currentState['status'] ?? 'IDLE'),
            'status_text' => $summary['status_text'] ?? (string) ($currentState['status'] ?? 'IDLE'),
            'room_state_text' => $summary['status_text'] ?? (string) ($currentState['status'] ?? 'IDLE'),
            'last_order_end_at' => $currentState['last_changed_at'] ?? null,
            'current_order' => $summary['current_order'] ?? null,
            'next_reservation' => null,
            'available_actions' => $summary['available_actions'] ?? ['detail'],
            'detail' => $room,
        ]);
    }

    public function transition(int $roomId, Request $request): JsonResponse
    {
        $action = trim((string) $request->input('action', ''));
        $remark = trim((string) $request->input('remark', ''));
        $roomDetail = $this->adminRoomService->show($roomId);
        $currentState = is_array($roomDetail['current_state'] ?? null) ? $roomDetail['current_state'] : [];
        $currentOrder = is_array($roomDetail['current_order'] ?? null) ? $roomDetail['current_order'] : [];
        $expectedStateVersion = (int) ($request->input('expected_state_version') ?? ($currentState['state_version'] ?? 0));
        $currentOrderId = $request->integer('current_order_id');
        if ($currentOrderId <= 0) {
            $currentOrderId = (int) ($currentOrder['id'] ?? $currentOrder['order_id'] ?? 0);
        }

        $mappedAction = match ($action) {
            'lock_room' => 'room_locked',
            'unlock_room' => 'room_unlocked',
            'mark_maintenance', 'mark_renovation' => 'room_marked_maintenance',
            'resume_room' => 'room_maintenance_cleared',
            'queue_cleaning' => 'room_use_finished',
            'start_cleaning' => 'room_clean_started',
            'finish_cleaning' => 'room_clean_finished',
            'force_finish_order' => 'room_use_finished',
            default => null,
        };

        if ($mappedAction === null) {
            return ApiResponse::validation([
                'action' => ['unsupported room state transition action.'],
            ]);
        }

        $result = $this->adminRoomService->changeState($roomId, \App\Modules\Room\Domain\DTO\AdminRoomStateChangeDto::fromPayload([
            'action' => $mappedAction,
            'expected_state_version' => $expectedStateVersion,
            'reason' => $remark !== '' ? $remark : 'merchant_room_transition',
            'operator_type' => 'merchant',
            'operator_id' => 1001,
            'current_order_id' => $currentOrderId > 0 ? $currentOrderId : null,
            'context' => [
                'merchant_action' => $action,
                'remark' => $remark,
            ],
        ]));

        return $this->show($roomId)->setStatusCode(200);
    }

    /**
     * @return array<string, mixed>
     */
    private function findMerchantRoomSummary(int $roomId, int $storeId): array
    {
        $list = $this->storeApplicationService->merchantRooms($storeId, []);
        $items = is_array($list['items'] ?? null) ? $list['items'] : [];

        foreach ($items as $item) {
            if ((int) ($item['id'] ?? 0) === $roomId || (int) ($item['room_id'] ?? 0) === $roomId) {
                return $item;
            }
        }

        return [];
    }
}
