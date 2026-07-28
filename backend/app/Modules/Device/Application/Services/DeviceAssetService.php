<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Models\DeviceAccessRecord;
use App\Models\DeviceOperationLog;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceBinding;
use App\Modules\Device\Domain\Entities\DeviceProtocol;
use App\Modules\Device\Domain\Entities\DeviceStatusLog;
use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceProtocolRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceStatusLogRepository;
use App\Shared\Exceptions\ApiException;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class DeviceAssetService
{
    public function __construct(
        private readonly EloquentDeviceRepository $deviceRepository,
        private readonly EloquentDeviceBindingRepository $deviceBindingRepository,
        private readonly EloquentDeviceProtocolRepository $deviceProtocolRepository,
        private readonly EloquentDeviceStatusLogRepository $deviceStatusLogRepository,
        private readonly DeviceLogService $deviceLogService,
        private readonly DeviceStateSnapshotService $deviceStateSnapshotService,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        $devices = $this->deviceRepository->search($filters);
        $deviceIds = array_values(array_filter(array_map(
            static fn (Device $device): ?int => $device->id,
            $devices
        )));
        $activeBindings = $this->deviceBindingRepository->findActiveRoomBindingsByDeviceIds($deviceIds);
        $storeNames = $this->storeNamesForDevices($devices);
        $roomNames = $this->roomNamesForBindings($activeBindings);

        $items = [];
        foreach ($devices as $device) {
            if ($device->id === null) {
                continue;
            }

            $binding = $activeBindings[$device->id] ?? null;

            if (isset($filters['room_id']) && (int) $filters['room_id'] !== ($binding?->roomId ?? 0)) {
                continue;
            }

            $protocol = $device->deviceProtocolId !== null
                ? $this->deviceProtocolRepository->findById($device->deviceProtocolId)
                : null;

            $items[] = [
                'id' => $device->id,
                'device_no' => $device->deviceNo,
                'name' => $device->name,
                'store_id' => $device->storeId,
                'store_name' => $device->storeId !== null ? ($storeNames[$device->storeId] ?? ('门店 #' . $device->storeId)) : null,
                'device_kind' => $device->deviceKind->value,
                'device_type' => $device->deviceType->value,
                'device_type_code' => $device->deviceTypeCode->value,
                'status' => $device->status->value,
                'online_status' => $device->onlineStatus->value,
                'serial_no' => $device->serialNo,
                'external_device_id' => $device->externalDeviceId,
                'current_binding' => $binding?->toArray(),
                'current_room_id' => $binding?->roomId,
                'current_room_name' => $binding?->roomId !== null ? ($roomNames[$binding->roomId] ?? ('房间 #' . $binding->roomId)) : null,
                'protocol' => $protocol?->toArray(),
                'metadata' => $device->metadata,
            ];
        }

        return [
            'module' => 'Device',
            'surface' => 'admin_device_asset',
            'items' => array_values($items),
            'total' => count($items),
            'filters' => [
                'store_id' => isset($filters['store_id']) ? (int) $filters['store_id'] : null,
                'room_id' => isset($filters['room_id']) ? (int) $filters['room_id'] : null,
                'device_type_code' => isset($filters['device_type_code']) ? (string) $filters['device_type_code'] : null,
                'online_status' => isset($filters['online_status']) ? (string) $filters['online_status'] : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function show(int $deviceId): ?array
    {
        $device = $this->deviceRepository->findById($deviceId);
        if ($device === null) {
            return null;
        }

        $bindings = array_map(
            static fn (DeviceBinding $binding): array => $binding->toArray(),
            $this->deviceBindingRepository->findByDeviceId($deviceId)
        );
        $currentBinding = $this->deviceBindingRepository->findActiveRoomBindingByDeviceId($deviceId);
        $storeName = $device->storeId !== null ? $this->findStoreName($device->storeId) : null;
        $currentRoomName = $currentBinding?->roomId !== null ? $this->findRoomName($currentBinding->roomId) : null;
        $protocol = $device->deviceProtocolId !== null
            ? $this->deviceProtocolRepository->findById($device->deviceProtocolId)
            : null;
        $recentLogs = $this->deviceLogService->query([
            'device_id' => $deviceId,
            'limit' => 12,
        ]);
        $recentStatusLogs = DB::table('device_status_logs')
            ->where('device_id', $deviceId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(function (object $row): array {
                return [
                    'id' => (int) $row->id,
                    'device_id' => (int) $row->device_id,
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                    'online_status' => (string) $row->online_status,
                    'source_type' => (string) $row->source_type,
                    'event_code' => (string) $row->event_code,
                    'message' => (string) $row->message,
                    'payload' => is_string($row->payload) ? json_decode($row->payload, true) : $row->payload,
                    'metadata' => is_string($row->metadata) ? json_decode($row->metadata, true) : $row->metadata,
                    'occurred_at' => (string) $row->occurred_at,
                ];
            })
            ->all();
        $recentOperationLogs = DeviceOperationLog::query()
            ->where('device_id', $deviceId)
            ->orderByDesc('occurred_at')
            ->limit(8)
            ->get()
            ->map(fn (DeviceOperationLog $row): array => $row->toArray())
            ->all();
        $recentAccessRecords = DeviceAccessRecord::query()
            ->where('device_id', $deviceId)
            ->orderByDesc('occurred_at')
            ->limit(8)
            ->get()
            ->map(fn (DeviceAccessRecord $row): array => $row->toArray())
            ->all();
        $snapshot = $this->deviceStateSnapshotService->snapshotForDevice($deviceId);

        return [
            'module' => 'Device',
            'surface' => 'admin_device_asset_detail',
            'device' => [
                'id' => $device->id,
                'device_no' => $device->deviceNo,
                'name' => $device->name,
                'store_id' => $device->storeId,
                'store_name' => $storeName,
                'device_kind' => $device->deviceKind->value,
                'device_type' => $device->deviceType->value,
                'device_type_code' => $device->deviceTypeCode->value,
                'status' => $device->status->value,
                'online_status' => $device->onlineStatus->value,
                'serial_no' => $device->serialNo,
                'external_device_id' => $device->externalDeviceId,
                'gateway_id' => $device->gatewayId,
                'gateway_device_id' => $device->gatewayDeviceId,
                'current_binding' => $currentBinding?->toArray(),
                'current_room_id' => $currentBinding?->roomId,
                'current_room_name' => $currentRoomName,
                'bindings' => $bindings,
                'protocol' => $protocol?->toArray(),
                'metadata' => $device->metadata,
                'snapshot' => $snapshot,
            ],
            'recent_logs' => $recentLogs,
            'recent_status_logs' => $recentStatusLogs,
            'recent_operation_logs' => $recentOperationLogs,
            'recent_access_records' => $recentAccessRecords,
            'metrics' => [
                'binding_count' => count($bindings),
                'log_count' => count($recentLogs),
                'status_log_count' => count($recentStatusLogs),
                'operation_log_count' => count($recentOperationLogs),
                'access_record_count' => count($recentAccessRecords),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function create(array $payload): array
    {
        $storeId = (int) $payload['store_id'];
        $this->assertStoreExists($storeId);

        if ($this->deviceRepository->findByDeviceNo((string) $payload['device_no']) !== null) {
            throw new ApiException(
                errorCode: 160413,
                message: 'device_no already exists',
                status: Response::HTTP_CONFLICT,
                data: ['reason' => 'duplicate_device_no', 'device_no' => $payload['device_no']],
            );
        }

        return DB::transaction(function () use ($payload, $storeId): array {
            $protocol = $this->resolveProtocol($payload);

            $device = $this->deviceRepository->upsert(new Device(
                id: null,
                deviceNo: (string) $payload['device_no'],
                name: (string) $payload['name'],
                deviceKind: $this->deviceKind((string) ($payload['device_kind'] ?? DeviceKind::ROOM_DEVICE->value)),
                deviceType: $this->deviceType((string) ($payload['device_type'] ?? DeviceType::UNKNOWN->value)),
                deviceTypeCode: $this->deviceTypeCode((string) $payload['device_type_code']),
                status: $this->deviceStatus((string) ($payload['status'] ?? DeviceStatus::ACTIVE->value)),
                gatewayTypeCode: $protocol->gatewayTypeCode,
                protocolProfileCode: $protocol->protocolProfileCode,
                gatewayId: isset($payload['gateway_id']) ? (int) $payload['gateway_id'] : null,
                gatewayDeviceId: isset($payload['gateway_device_id']) ? (int) $payload['gateway_device_id'] : null,
                serialNo: $this->nullableString($payload['serial_no'] ?? null),
                externalDeviceId: $this->nullableString($payload['external_device_id'] ?? null),
                metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
                storeId: $storeId,
                deviceProtocolId: $protocol->id,
                onlineStatus: $this->onlineStatus((string) ($payload['online_status'] ?? OnlineStatus::UNKNOWN->value)),
            ));

            $this->deviceStatusLogRepository->save(new DeviceStatusLog(
                id: null,
                deviceId: $device->id ?? 0,
                storeId: $storeId,
                roomId: null,
                onlineStatus: $device->onlineStatus,
                sourceType: 'manual',
                eventCode: 'device_created',
                message: 'Device asset created.',
                payload: [
                    'device_no' => $device->deviceNo,
                    'device_protocol_id' => $device->deviceProtocolId,
                ],
                metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
                occurredAt: new DateTimeImmutable(),
            ));

            return [
                'module' => 'Device',
                'surface' => 'admin_device_asset',
                'device' => $device->toArray(),
                'protocol' => $protocol->toArray(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function bindRoom(int $deviceId, array $payload): array
    {
        $device = $this->deviceRepository->findById($deviceId);
        if ($device === null) {
            throw new ApiException(
                errorCode: 160404,
                message: 'device not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'device_not_found', 'device_id' => $deviceId],
            );
        }

        $room = DB::table('rooms')
            ->select(['id', 'store_id'])
            ->where('id', (int) $payload['room_id'])
            ->whereNull('deleted_at')
            ->first();

        if ($room === null) {
            throw new ApiException(
                errorCode: 160411,
                message: 'room not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'room_not_found', 'room_id' => $payload['room_id']],
            );
        }

        $roomStoreId = (int) $room->store_id;
        if ($device->storeId !== null && $device->storeId !== $roomStoreId) {
            throw new ApiException(
                errorCode: 160410,
                message: 'room store does not match device store',
                status: Response::HTTP_CONFLICT,
                data: [
                    'reason' => 'cross_store_binding',
                    'device_store_id' => $device->storeId,
                    'room_store_id' => $roomStoreId,
                ],
            );
        }

        $activeBinding = $this->deviceBindingRepository->findActiveRoomBindingByDeviceId($deviceId);
        if ($activeBinding !== null && $activeBinding->roomId === (int) $payload['room_id']) {
            throw new ApiException(
                errorCode: 160409,
                message: 'device already bound to room',
                status: Response::HTTP_CONFLICT,
                data: [
                    'reason' => 'duplicate_room_binding',
                    'device_id' => $deviceId,
                    'room_id' => (int) $payload['room_id'],
                ],
            );
        }

        return DB::transaction(function () use ($deviceId, $payload, $roomStoreId, $activeBinding): array {
            if ($activeBinding !== null) {
                $this->deviceBindingRepository->deactivateActiveRoomBindings($deviceId);
            }

            $binding = $this->deviceBindingRepository->save(new DeviceBinding(
                id: null,
                deviceId: $deviceId,
                bindingType: 'room',
                storeId: $roomStoreId,
                roomId: (int) $payload['room_id'],
                metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
                activeFlag: true,
                boundAt: new DateTimeImmutable(),
            ));

            return [
                'module' => 'Device',
                'surface' => 'admin_device_asset_binding',
                'binding' => $binding->toArray(),
                'previous_binding' => $activeBinding?->toArray(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveProtocol(array $payload): DeviceProtocol
    {
        if (isset($payload['device_protocol_id']) && is_numeric($payload['device_protocol_id'])) {
            $protocol = $this->deviceProtocolRepository->findById((int) $payload['device_protocol_id']);
            if ($protocol === null) {
                throw new ApiException(
                    errorCode: 160412,
                    message: 'device protocol not found',
                    status: Response::HTTP_NOT_FOUND,
                    data: ['reason' => 'protocol_not_found', 'device_protocol_id' => (int) $payload['device_protocol_id']],
                );
            }

            return $protocol;
        }

        if (! isset($payload['protocol'])) {
            throw new ApiException(
                errorCode: 160414,
                message: 'protocol payload is required',
                status: Response::HTTP_UNPROCESSABLE_ENTITY,
                data: ['reason' => 'protocol_required'],
            );
        }

        /** @var array<string, mixed> $protocolPayload */
        $protocolPayload = is_array($payload['protocol']) ? $payload['protocol'] : [];

        return $this->deviceProtocolRepository->save(new DeviceProtocol(
            id: null,
            protocolNo: 'DPT-' . (string) Str::ulid(),
            name: (string) ($protocolPayload['name'] ?? ((string) $protocolPayload['protocol_type'] . ' protocol')),
            protocolType: (string) $protocolPayload['protocol_type'],
            protocolProfileCode: $this->protocolProfileCode((string) ($protocolPayload['protocol_profile_code'] ?? ProtocolProfileCode::NONE->value)),
            gatewayTypeCode: $this->gatewayTypeCode((string) ($protocolPayload['gateway_type_code'] ?? GatewayTypeCode::NONE->value)),
            enabledFlag: (bool) ($protocolPayload['enabled_flag'] ?? true),
            config: is_array($protocolPayload['config'] ?? null) ? $protocolPayload['config'] : [],
            metadata: is_array($protocolPayload['metadata'] ?? null) ? $protocolPayload['metadata'] : [],
        ));
    }

    private function assertStoreExists(int $storeId): void
    {
        $exists = DB::table('stores')
            ->where('id', $storeId)
            ->whereNull('deleted_at')
            ->exists();

        if (! $exists) {
            throw new ApiException(
                errorCode: 160415,
                message: 'store not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'store_not_found', 'store_id' => $storeId],
            );
        }
    }

    /**
     * @param list<Device> $devices
     * @return array<int, string>
     */
    private function storeNamesForDevices(array $devices): array
    {
        $storeIds = array_values(array_unique(array_filter(array_map(
            static fn (Device $device): ?int => $device->storeId,
            $devices
        ))));

        if ($storeIds === []) {
            return [];
        }

        return DB::table('stores')
            ->whereIn('id', $storeIds)
            ->whereNull('deleted_at')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn ($name, $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * @param array<int, DeviceBinding> $bindings
     * @return array<int, string>
     */
    private function roomNamesForBindings(array $bindings): array
    {
        $roomIds = array_values(array_unique(array_filter(array_map(
            static fn (DeviceBinding $binding): ?int => $binding->roomId,
            $bindings
        ))));

        if ($roomIds === []) {
            return [];
        }

        return DB::table('rooms')
            ->whereIn('id', $roomIds)
            ->whereNull('deleted_at')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn ($name, $id): array => [(int) $id => (string) $name])
            ->all();
    }

    private function findStoreName(int $storeId): string
    {
        $name = DB::table('stores')
            ->where('id', $storeId)
            ->whereNull('deleted_at')
            ->value('name');

        return is_string($name) && $name !== '' ? $name : ('门店 #' . $storeId);
    }

    private function findRoomName(int $roomId): string
    {
        $name = DB::table('rooms')
            ->where('id', $roomId)
            ->whereNull('deleted_at')
            ->value('name');

        return is_string($name) && $name !== '' ? $name : ('房间 #' . $roomId);
    }

    private function deviceKind(string $value): DeviceKind
    {
        return DeviceKind::tryFrom($value) ?? DeviceKind::UNKNOWN;
    }

    private function deviceType(string $value): DeviceType
    {
        return DeviceType::tryFrom($value) ?? DeviceType::UNKNOWN;
    }

    private function deviceTypeCode(string $value): DeviceTypeCode
    {
        return DeviceTypeCode::tryFrom($value) ?? DeviceTypeCode::UNKNOWN;
    }

    private function deviceStatus(string $value): DeviceStatus
    {
        return DeviceStatus::tryFrom($value) ?? DeviceStatus::ACTIVE;
    }

    private function gatewayTypeCode(string $value): GatewayTypeCode
    {
        return GatewayTypeCode::tryFrom($value) ?? GatewayTypeCode::NONE;
    }

    private function protocolProfileCode(string $value): ProtocolProfileCode
    {
        return ProtocolProfileCode::tryFrom($value) ?? ProtocolProfileCode::NONE;
    }

    private function onlineStatus(string $value): OnlineStatus
    {
        return OnlineStatus::tryFrom($value) ?? OnlineStatus::UNKNOWN;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
