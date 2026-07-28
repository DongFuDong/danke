<?php

declare(strict_types=1);

namespace App\Modules\MerchantOps\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Device\Application\Services\DeviceCommandService;
use App\Modules\StoreCenter\Application\Services\StoreApplicationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LegacyMerchantCompatController extends Controller
{
    public function __construct(
        private readonly StoreApplicationService $storeApplicationService,
        private readonly DeviceCommandService $deviceCommandService,
    ) {
    }

    public function cleaningIndex(Request $request): JsonResponse
    {
        $storeId = (int) $request->input('store_id', $request->header('X-Store-Id', 0));
        $payload = $this->storeApplicationService->merchantRooms($storeId, []);
        $items = array_values(array_filter(
            is_array($payload['items'] ?? null) ? $payload['items'] : [],
            static fn (array $item): bool => in_array(strtoupper((string) ($item['status'] ?? '')), ['WAIT_CLEAN', 'CLEANING'], true),
        ));

        return ApiResponse::success([
            'items' => array_map(function (array $item): array {
                $status = strtoupper((string) ($item['status'] ?? 'WAIT_CLEAN'));
                return [
                    'id' => (string) ($item['room_id'] ?? $item['id']),
                    'room_id' => (string) ($item['room_id'] ?? $item['id']),
                    'carport_id' => (string) ($item['room_id'] ?? $item['id']),
                    'carport_name' => $item['room_name'] ?? $item['carport_name'] ?? '',
                    'room_name' => $item['room_name'] ?? $item['carport_name'] ?? '',
                    'carport_cate_name' => $item['cate_name'] ?? $item['category_name'] ?? '',
                    'category_name' => $item['category_name'] ?? $item['cate_name'] ?? '',
                    'status' => $status,
                    'status_text' => $item['status_text'] ?? $status,
                    'tnUseTimeLong' => 0,
                    'tnTimeLong' => 0,
                    'light_on' => 0,
                    'door_open' => 0,
                    'updated_at' => $item['last_order_end_at'] ?? now()->toDateTimeString(),
                ];
            }, $items),
        ]);
    }

    public function cleaningDetail(Request $request): JsonResponse
    {
        $roomId = (int) ($request->input('carport_id', $request->input('id', 0)));
        $storeId = (int) $request->input('store_id', $request->header('X-Store-Id', 0));
        $payload = $this->storeApplicationService->merchantRooms($storeId, []);
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        foreach ($items as $item) {
            if ((int) ($item['room_id'] ?? $item['id'] ?? 0) !== $roomId) {
                continue;
            }

            return ApiResponse::success([
                [
                    'id' => (string) $roomId,
                    'room_id' => (string) $roomId,
                    'carport_id' => (string) $roomId,
                    'carport_name' => $item['room_name'] ?? $item['carport_name'] ?? '',
                    'room_name' => $item['room_name'] ?? $item['carport_name'] ?? '',
                    'carport_cate_name' => $item['cate_name'] ?? $item['category_name'] ?? '',
                    'category_name' => $item['category_name'] ?? $item['cate_name'] ?? '',
                    'status' => strtoupper((string) ($item['status'] ?? 'WAIT_CLEAN')),
                    'status_text' => $item['status_text'] ?? '',
                    'tnUseTimeLong' => 0,
                    'tnTimeLong' => 0,
                    'light_on' => 0,
                    'door_open' => 0,
                    'updated_at' => $item['last_order_end_at'] ?? now()->toDateTimeString(),
                ],
            ]);
        }

        return ApiResponse::success([]);
    }

    public function cleaningStart(Request $request): JsonResponse
    {
        $roomId = (int) $request->input('carport_id', 0);
        app(MerchantRoomOpsController::class)->transition($roomId, new Request([
            'action' => 'start_cleaning',
            'remark' => 'legacy_cleaning_start',
        ]));

        return ApiResponse::success([
            'room_id' => $roomId,
            'status' => 'CLEANING',
        ], 'cleaning started');
    }

    public function cleaningFinish(Request $request): JsonResponse
    {
        $roomId = (int) $request->input('carport_id', 0);
        app(MerchantRoomOpsController::class)->transition($roomId, new Request([
            'action' => 'finish_cleaning',
            'remark' => 'legacy_cleaning_finish',
        ]));

        return ApiResponse::success([
            'room_id' => $roomId,
            'status' => 'IDLE',
        ], 'cleaning finished');
    }

    public function cleaningTurnDevice(Request $request): JsonResponse
    {
        return $this->turnDevice($request);
    }

    public function storeDeviceList(Request $request): JsonResponse
    {
        $storeId = (int) $request->input('store_id', $request->header('X-Store-Id', 0));
        $items = DB::table('devices')
            ->where('store_id', $storeId)
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'device_id' => (int) $row->id,
                'name' => (string) $row->name,
                'device_name' => (string) $row->name,
                'device_no' => (string) $row->device_no,
                'type' => (string) $row->device_type_code,
                'type_name' => (string) $row->device_type,
                'status' => (string) $row->online_status,
                'status_text' => (string) $row->online_status,
                'room_id' => $this->findRoomIdForDevice((int) $row->id),
            ])
            ->values()
            ->all();

        return ApiResponse::success([
            'items' => $items,
        ]);
    }

    public function roomDevices(Request $request): JsonResponse
    {
        $roomId = (int) $request->input('carport_id', $request->input('room_id', 0));
        $items = DB::table('device_binds')
            ->join('devices', 'devices.id', '=', 'device_binds.device_id')
            ->where('device_binds.room_id', $roomId)
            ->where('device_binds.active_flag', 1)
            ->orderBy('devices.id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'device_id' => (int) $row->id,
                'name' => (string) $row->name,
                'device_name' => (string) $row->name,
                'device_no' => (string) $row->device_no,
                'type' => (string) $row->device_type_code,
                'type_name' => (string) $row->device_type,
                'room_id' => $roomId,
                'carport_id' => $roomId,
                'room_name' => $this->findRoomName($roomId),
                'carport_name' => $this->findRoomName($roomId),
                'status' => (string) $row->online_status,
                'status_text' => (string) $row->online_status,
            ])
            ->values()
            ->all();

        return ApiResponse::success([
            'items' => $items,
        ]);
    }

    public function roomDeviceStatus(Request $request): JsonResponse
    {
        return $this->roomDevices($request);
    }

    public function openDoor(Request $request): JsonResponse
    {
        $deviceId = (int) ($request->input('device_id', 0));
        if ($deviceId <= 0) {
            $roomId = (int) $request->input('carport_id', $request->input('room_id', 0));
            $deviceId = $this->findDoorDeviceId($roomId, (int) $request->input('store_id', 0));
        }

        if ($deviceId <= 0) {
            return ApiResponse::error(140404, 'door device not found', 404);
        }

        $command = $this->deviceCommandService->createOpenDoorCommand(
            deviceId: $deviceId,
            businessPayload: $request->all(),
            idempotencyKey: 'legacy-door-' . $deviceId . '-' . now()->timestamp,
            storeId: $request->integer('store_id') ?: null,
            roomId: $request->integer('carport_id') ?: $request->integer('room_id') ?: null,
            requestSource: 'legacy.store.openDoor',
        );

        return ApiResponse::success([
            'command_no' => $command->commandNo,
            'status' => $command->status->value,
            'device_id' => $command->deviceId,
        ], 'door open command queued');
    }

    public function rebootDoor(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'status' => 'accepted',
            'message' => 'reboot door is reserved for local test environment',
            'payload' => $request->all(),
        ], 'reboot accepted');
    }

    public function turnDevice(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'status' => 'accepted',
            'payload' => $request->all(),
        ], 'device action accepted');
    }

    public function projectorCommand(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'status' => 'accepted',
            'payload' => $request->all(),
        ], 'projector command accepted');
    }

    private function findRoomIdForDevice(int $deviceId): ?int
    {
        $roomId = DB::table('device_binds')
            ->where('device_id', $deviceId)
            ->where('active_flag', 1)
            ->value('room_id');

        return is_numeric($roomId) ? (int) $roomId : null;
    }

    private function findRoomName(int $roomId): string
    {
        return (string) (DB::table('rooms')->where('id', $roomId)->value('name') ?? ('Room #' . $roomId));
    }

    private function findDoorDeviceId(int $roomId, int $storeId): int
    {
        if ($roomId > 0) {
            $deviceId = DB::table('device_binds')
                ->join('devices', 'devices.id', '=', 'device_binds.device_id')
                ->where('device_binds.room_id', $roomId)
                ->where('device_binds.active_flag', 1)
                ->orderBy('devices.id')
                ->value('devices.id');

            if (is_numeric($deviceId)) {
                return (int) $deviceId;
            }
        }

        if ($storeId > 0) {
            $deviceId = DB::table('devices')
                ->where('store_id', $storeId)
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
