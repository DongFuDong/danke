<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Adapters\LegacyDeviceReadAdapter;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceBinding;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceProtocolRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceRepository;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class DeviceMerchantUserService
{
    public function __construct(
        private readonly EloquentDeviceRepository $deviceRepository,
        private readonly EloquentDeviceBindingRepository $bindingRepository,
        private readonly EloquentDeviceProtocolRepository $protocolRepository,
        private readonly LegacyDeviceReadAdapter $legacyDeviceReadAdapter,
        private readonly DeviceCommandService $deviceCommandService,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listStoreDevices(int $storeId, array $filters = []): array
    {
        if ($storeId <= 0) {
            return [
                'items' => [],
                'meta' => [
                    'store_id' => $storeId,
                    'source' => 'none',
                ],
            ];
        }

        $devices = $this->deviceRepository->search([
            'store_id' => $storeId,
            'device_type_code' => $filters['device_type_code'] ?? null,
            'online_status' => $filters['online_status'] ?? null,
        ]);

        if ($devices !== []) {
            $items = array_map(fn (Device $device): array => $this->toMerchantDeviceRow($device), $devices);

            if (($filters['type'] ?? null) === 'video') {
                $items = array_values(array_filter($items, static fn (array $item): bool => $item['category_code'] === 'video'));
            }

            return [
                'items' => array_values($items),
                'meta' => [
                    'store_id' => $storeId,
                    'source' => 'new_truth',
                ],
            ];
        }

        $legacy = $this->legacyDeviceReadAdapter->read([
            'store_devices' => DB::connection('legacy_mysql')->table('hy_store_device')->where('store_id', $storeId)->get()->map(fn (object $row): array => (array) $row)->all(),
            'store_controls' => DB::connection('legacy_mysql')->table('hy_store_control')->where('store_id', $storeId)->get()->map(fn (object $row): array => (array) $row)->all(),
            'store_monitors' => DB::connection('legacy_mysql')->table('hy_store_monitor')->where('store_id', $storeId)->get()->map(fn (object $row): array => (array) $row)->all(),
            'store_jiankongs' => DB::connection('legacy_mysql')->table('hy_store_jiankong')->where('store_id', $storeId)->get()->map(fn (object $row): array => (array) $row)->all(),
            'store_cupboard_devices' => DB::connection('legacy_mysql')->table('hy_store_cupboard_device')->where('store_id', $storeId)->get()->map(fn (object $row): array => (array) $row)->all(),
            'store_cupboard_doors' => DB::connection('legacy_mysql')->table('hy_store_cupboard_door')->where('store_id', $storeId)->get()->map(fn (object $row): array => (array) $row)->all(),
        ]);

        $items = array_map(function ($item): array {
            $payload = $item->toArray();
            $binding = $payload['bindings'][1] ?? $payload['bindings'][0] ?? null;
            $roomId = $binding['room_id'] ?? null;
            $raw = is_array($payload['metadata']['raw'] ?? null) ? $payload['metadata']['raw'] : [];

            if (($payload['device_type_code'] ?? '') === DeviceTypeCode::CAMERA_MONITOR->value) {
                $roomId = $roomId ?: $this->resolveLegacyMonitorRoomId($storeId, $raw);
            }

            return [
                'id' => $payload['id'],
                'device_id' => $payload['id'],
                'name' => $payload['name'],
                'device_name' => $payload['name'],
                'device_no' => $payload['device_no'],
                'type' => $payload['device_type_code'],
                'type_name' => $payload['device_type'],
                'device_type_code' => $payload['device_type_code'],
                'status' => $payload['online_status'],
                'status_text' => $this->toStatusText((string) $payload['online_status']),
                'room_id' => $roomId,
                'carport_id' => $roomId,
                'room_name' => $roomId ? $this->findLegacyRoomName((int) $roomId) : '',
                'carport_name' => $roomId ? $this->findLegacyRoomName((int) $roomId) : '',
                'category_code' => $payload['device_type_code'] === DeviceTypeCode::CAMERA_MONITOR->value ? 'video' : 'device',
                'detail_text' => $payload['legacy_source_table'] ?? 'legacy_device',
                'source' => 'legacy_adapter',
                'deviceSerial' => $raw['deviceSerial'] ?? $raw['device_serial'] ?? '',
                'channelNo' => $raw['channelNo'] ?? $raw['channel_no'] ?? 1,
                'pull_addr' => $raw['pull_addr'] ?? '',
                'platform' => $this->extractLegacyMonitorPlatform($raw),
            ];
        }, $legacy);

        if (($filters['type'] ?? null) === 'video') {
            $items = array_values(array_filter($items, static fn (array $item): bool => $item['category_code'] === 'video'));
        }

        return [
            'items' => array_values($items),
            'meta' => [
                'store_id' => $storeId,
                'source' => 'legacy_adapter',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listRoomDevices(int $storeId, int $roomId): array
    {
        $items = DB::table('device_binds')
            ->join('devices', 'devices.id', '=', 'device_binds.device_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'device_binds.room_id')
            ->where('device_binds.active_flag', 1)
            ->where('device_binds.room_id', $roomId)
            ->when($storeId > 0, fn ($query) => $query->where('device_binds.store_id', $storeId))
            ->orderBy('devices.id')
            ->get([
                'devices.id',
                'devices.name',
                'devices.device_no',
                'devices.device_type',
                'devices.device_type_code',
                'devices.online_status',
                'devices.metadata',
                'device_binds.room_id',
                'rooms.name as room_name',
            ])
            ->map(function (object $row): array {
                return [
                    'id' => (int) $row->id,
                    'device_id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'device_name' => (string) $row->name,
                    'device_no' => (string) $row->device_no,
                    'type' => (string) $row->device_type_code,
                    'type_name' => $this->deviceTypeText((string) $row->device_type_code),
                    'device_type_code' => (string) $row->device_type_code,
                    'status' => (string) $row->online_status,
                    'status_text' => $this->toStatusText((string) $row->online_status),
                    'room_id' => (int) $row->room_id,
                    'carport_id' => (int) $row->room_id,
                    'room_name' => (string) ($row->room_name ?? ('Room #' . $row->room_id)),
                    'carport_name' => (string) ($row->room_name ?? ('Room #' . $row->room_id)),
                    'category_code' => $this->categoryCode((string) $row->device_type_code),
                    'detail_text' => $this->buildDetailText(is_string($row->metadata) ? json_decode($row->metadata, true) ?: [] : []),
                    'source' => 'new_truth',
                ];
            })
            ->all();

        return [
            'items' => $items,
            'meta' => [
                'store_id' => $storeId,
                'room_id' => $roomId,
                'source' => 'new_truth',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function roomDeviceStatus(int $storeId, int $roomId): array
    {
        $rows = $this->listRoomDevices($storeId, $roomId)['items'] ?? [];

        return [
            'items' => array_map(static function (array $row): array {
                return [
                    'id' => $row['id'],
                    'device_id' => $row['device_id'],
                    'type' => $row['type'],
                    'status' => $row['status'],
                    'status_text' => $row['status_text'],
                    'room_id' => $row['room_id'],
                    'carport_id' => $row['carport_id'],
                ];
            }, $rows),
            'meta' => [
                'store_id' => $storeId,
                'room_id' => $roomId,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function openDoorByRoomOrDevice(array $payload, string $requestSource): array
    {
        $storeId = (int) ($payload['store_id'] ?? 0);
        $roomId = (int) ($payload['room_id'] ?? $payload['carport_id'] ?? 0);
        $deviceId = (int) ($payload['device_id'] ?? 0);

        if ($deviceId <= 0) {
            $deviceId = $this->resolveDeviceIdForRoom($roomId, $storeId, [
                DeviceTypeCode::DOOR_LOCK->value,
                'access_control',
                'lock',
                DeviceTypeCode::CUPBOARD_DOOR->value,
            ]);
        }

        if ($deviceId <= 0) {
            throw new ApiException(
                errorCode: 160404,
                message: 'device not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'device_not_found'],
            );
        }

        $command = $this->deviceCommandService->createOpenDoorCommand(
            deviceId: $deviceId,
            businessPayload: $payload + ['door_number' => (int) ($payload['door_number'] ?? 1)],
            idempotencyKey: sprintf('%s:%d:%d:%s', $requestSource, $deviceId, $roomId, (string) now()->timestamp),
            storeId: $storeId > 0 ? $storeId : null,
            roomId: $roomId > 0 ? $roomId : null,
            orderNo: isset($payload['order_no']) ? (string) $payload['order_no'] : null,
            requestSource: $requestSource,
        );

        return [
            'command_no' => $command->commandNo,
            'status' => $command->status->value,
            'device_id' => $command->deviceId,
            'room_id' => $roomId > 0 ? $roomId : null,
            'store_id' => $storeId > 0 ? $storeId : null,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function turnDevice(array $payload, string $requestSource): array
    {
        $storeId = (int) ($payload['store_id'] ?? 0);
        $roomId = (int) ($payload['room_id'] ?? $payload['carport_id'] ?? 0);
        $deviceId = (int) ($payload['device_id'] ?? 0);
        $turn = (int) ($payload['turn'] ?? $payload['is_open'] ?? 1);

        if ($deviceId <= 0 && $roomId > 0) {
            $devices = $this->listRoomDevices($storeId, $roomId)['items'] ?? [];
            $deviceId = (int) ($devices[0]['device_id'] ?? 0);
        }

        if ($deviceId <= 0) {
            throw new ApiException(
                errorCode: 160404,
                message: 'device not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'device_not_found'],
            );
        }

        $command = $turn === 1
            ? $this->deviceCommandService->deviceOn(new \App\Modules\Device\Domain\DTO\DeviceCommandRequestDto(
                commandNo: sprintf('device_on:%d:%s', $deviceId, now()->format('YmdHis')),
                commandType: 'DEVICE_ON',
                requestSource: $requestSource,
                gatewayCode: 'mqtt',
                deviceId: $deviceId,
                storeId: $storeId > 0 ? $storeId : null,
                roomId: $roomId > 0 ? $roomId : null,
                businessPayload: [
                    'duration' => (int) ($payload['duration'] ?? 3600),
                    'channel_no' => (int) ($payload['channel_no'] ?? 1),
                    'switch_status' => 'on',
                ],
                commandPayload: $payload,
            ))
            : $this->deviceCommandService->deviceOff(new \App\Modules\Device\Domain\DTO\DeviceCommandRequestDto(
                commandNo: sprintf('device_off:%d:%s', $deviceId, now()->format('YmdHis')),
                commandType: 'DEVICE_OFF',
                requestSource: $requestSource,
                gatewayCode: 'mqtt',
                deviceId: $deviceId,
                storeId: $storeId > 0 ? $storeId : null,
                roomId: $roomId > 0 ? $roomId : null,
                businessPayload: [
                    'channel_no' => (int) ($payload['channel_no'] ?? 1),
                    'switch_status' => 'off',
                ],
                commandPayload: $payload,
            ));

        return [
            'command_no' => $command->commandNo,
            'status' => $command->status->value,
            'device_id' => $command->deviceId,
            'turn' => $turn,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublicDeviceTypes(): array
    {
        return [
            'data' => [
                ['id' => 2, 'text' => '空调'],
                ['id' => 3, 'text' => '灯光'],
                ['id' => 5, 'text' => '投影控制器'],
                ['id' => 11, 'text' => '窗帘'],
                ['id' => 12, 'text' => '插座'],
                ['id' => 13, 'text' => '氛围灯'],
            ],
        ];
    }
    /**
     * @return array<string, mixed>
     */
    public function getDeviceDetail(int $deviceId): array
    {
        $device = $this->deviceRepository->findById($deviceId);
        if ($device === null) {
            $legacyMonitor = $this->findLegacyMonitorById($deviceId);
            if ($legacyMonitor !== null) {
                $roomId = $this->resolveLegacyMonitorRoomId((int) ($legacyMonitor['store_id'] ?? 0), $legacyMonitor);

                return [
                    'id' => (int) ($legacyMonitor['id'] ?? $deviceId),
                    'device_id' => (int) ($legacyMonitor['id'] ?? $deviceId),
                    'deviceId' => (int) ($legacyMonitor['id'] ?? $deviceId),
                    'name' => (string) ($legacyMonitor['name'] ?? '监控画面'),
                    'device_name' => (string) ($legacyMonitor['name'] ?? '监控画面'),
                    'device_no' => (string) ($legacyMonitor['sn'] ?? ''),
                    'deviceNo' => (string) ($legacyMonitor['sn'] ?? ''),
                    'status' => (int) ($legacyMonitor['status'] ?? 1),
                    'type' => 6,
                    'typeS' => '监控',
                    'lock_type' => 1,
                    'lock_no' => (string) ($legacyMonitor['sn'] ?? ''),
                    'lock_sn' => (string) ($legacyMonitor['deviceSerial'] ?? ''),
                    'prd_type' => 1,
                    'device_sn' => (string) ($legacyMonitor['deviceSerial'] ?? ''),
                    'device_sn_text' => (string) ($legacyMonitor['deviceSerial'] ?? ''),
                    'store_id' => (int) ($legacyMonitor['store_id'] ?? 0),
                    'room_id' => $roomId,
                    'carport_id' => $roomId,
                    'access_qr' => '',
                    'is_pub' => 1,
                    'is_ai' => 0,
                    'led_is_bluetooth' => 0,
                    'ktbl_prd_id' => '',
                    'ktbl_dev_name' => '',
                    'is_ktbl_only' => 0,
                    'ktbl_type' => 1,
                    'protocol' => null,
                    'sn' => (string) ($legacyMonitor['sn'] ?? ''),
                    'pull_addr' => (string) ($legacyMonitor['pull_addr'] ?? ''),
                    'deviceSerial' => (string) ($legacyMonitor['deviceSerial'] ?? ''),
                    'device_serial' => (string) ($legacyMonitor['deviceSerial'] ?? ''),
                    'channelNo' => (int) ($legacyMonitor['channelNo'] ?? 1),
                    'channel_no' => (int) ($legacyMonitor['channelNo'] ?? 1),
                    'productCode' => (string) ($legacyMonitor['productCode'] ?? ''),
                    'projectId' => (string) ($legacyMonitor['projectId'] ?? ''),
                    'platform' => (string) ($legacyMonitor['platform'] ?? 'legacy'),
                    'remark' => (string) ($legacyMonitor['remark'] ?? ''),
                    'is_wonderful_show' => (int) ($legacyMonitor['is_wonderful_show'] ?? 0),
                    'sort' => (int) ($legacyMonitor['sort'] ?? 1),
                    'metadata' => [
                        'scene' => 'monitor',
                        'raw' => $legacyMonitor,
                    ],
                ];
            }

            throw new ApiException(
                errorCode: 160404,
                message: 'device not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'device_not_found'],
            );
        }

        $protocol = $device->deviceProtocolId ? $this->protocolRepository->findById($device->deviceProtocolId) : null;
        $binding = $this->bindingRepository->findActiveRoomBindingByDeviceId($deviceId);
        $metadata = $device->metadata;

        return [
            'id' => $device->id,
            'device_id' => $device->id,
            'deviceId' => $device->id,
            'name' => $device->name,
            'device_name' => $device->name,
            'device_no' => $device->deviceNo,
            'deviceNo' => $device->deviceNo,
            'status' => $device->status->value === 'disabled' ? 0 : 1,
            'type' => $this->legacyTypeByCode($device->deviceTypeCode->value),
            'typeS' => $this->deviceTypeText($device->deviceTypeCode->value),
            'lock_type' => $metadata['lock_type'] ?? ($protocol?->protocolProfileCode->value === 'low_device_box' ? 3 : 1),
            'lock_no' => $device->deviceNo,
            'lock_sn' => $device->serialNo ?? '',
            'prd_type' => $metadata['prd_type'] ?? 1,
            'device_sn' => $device->serialNo ?? '',
            'device_sn_text' => $device->serialNo ?? '',
            'store_id' => $device->storeId,
            'room_id' => $binding?->roomId,
            'carport_id' => $binding?->roomId,
            'access_qr' => $metadata['access_qr'] ?? '',
            'is_pub' => $metadata['is_pub'] ?? 1,
            'is_ai' => $metadata['is_ai'] ?? 0,
            'led_is_bluetooth' => $metadata['led_is_bluetooth'] ?? 0,
            'ktbl_prd_id' => $metadata['ktbl_prd_id'] ?? '',
            'ktbl_dev_name' => $metadata['ktbl_dev_name'] ?? '',
            'is_ktbl_only' => $metadata['is_ktbl_only'] ?? 0,
            'ktbl_type' => $metadata['ktbl_type'] ?? 1,
            'protocol' => $protocol?->toArray(),
            'metadata' => $metadata,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function saveDeviceDetail(array $payload, string $scene): array
    {
        $deviceId = (int) ($payload['id'] ?? 0);
        $storeId = (int) ($payload['store_id'] ?? 0);
        $roomId = (int) ($payload['room_id'] ?? $payload['carport_id'] ?? 0);
        $deviceNo = trim((string) ($payload['device_no'] ?? $payload['lock_no'] ?? ''));
        $name = trim((string) ($payload['name'] ?? $payload['device_name'] ?? ''));

        if ($storeId <= 0 || $deviceNo === '' || $name === '') {
            throw new ApiException(
                errorCode: 160422,
                message: 'invalid device payload',
                status: Response::HTTP_UNPROCESSABLE_ENTITY,
                data: ['reason' => 'invalid_device_payload'],
            );
        }

        $protocol = $this->ensureProtocolForScene($scene, $payload);
        $existing = $deviceId > 0 ? $this->deviceRepository->findById($deviceId) : null;
        $typeCode = $this->deviceTypeCodeByScene($scene, $payload);

        $device = $this->deviceRepository->upsert(new Device(
            id: $existing?->id,
            deviceNo: $deviceNo,
            name: $name,
            deviceKind: $this->deviceKindByCode($typeCode, $roomId > 0),
            deviceType: $this->deviceTypeByCode($typeCode),
            deviceTypeCode: $typeCode,
            status: (($payload['status'] ?? 1) === 0)
                ? \App\Modules\Device\Domain\Enums\DeviceStatus::DISABLED
                : \App\Modules\Device\Domain\Enums\DeviceStatus::ACTIVE,
            gatewayTypeCode: $protocol->gatewayTypeCode,
            protocolProfileCode: $protocol->protocolProfileCode,
            gatewayId: $existing?->gatewayId,
            gatewayDeviceId: $existing?->gatewayDeviceId,
            serialNo: trim((string) ($payload['lock_sn'] ?? $payload['serial_no'] ?? $payload['device_sn'] ?? '')) ?: null,
            externalDeviceId: trim((string) ($payload['device_id'] ?? $payload['external_device_id'] ?? '')) ?: null,
            metadata: $this->mergeMetadata($existing?->metadata ?? [], $payload, $scene),
            storeId: $storeId,
            deviceProtocolId: $protocol->id,
            onlineStatus: $existing?->onlineStatus ?? \App\Modules\Device\Domain\Enums\OnlineStatus::UNKNOWN,
        ));

        if ($roomId > 0) {
            $active = $this->bindingRepository->findActiveRoomBindingByDeviceId($device->id ?? 0);
            if ($active === null || $active->roomId !== $roomId) {
                if ($active !== null) {
                    $this->bindingRepository->deactivateActiveRoomBindings($device->id ?? 0);
                }

                $this->bindingRepository->save(new DeviceBinding(
                    id: null,
                    deviceId: $device->id ?? 0,
                    bindingType: 'room',
                    storeId: $storeId,
                    roomId: $roomId,
                    metadata: ['scene' => $scene],
                    activeFlag: true,
                    boundAt: new \DateTimeImmutable(),
                ));
            }
        }

        return $this->getDeviceDetail($device->id ?? 0);
    }

    private function toMerchantDeviceRow(Device $device): array
    {
        $binding = $this->bindingRepository->findActiveRoomBindingByDeviceId($device->id ?? 0);
        $metadata = $device->metadata;

        return [
            'id' => $device->id,
            'device_id' => $device->id,
            'name' => $device->name,
            'device_name' => $device->name,
            'device_no' => $device->deviceNo,
            'type' => $device->deviceTypeCode->value,
            'type_name' => $this->deviceTypeText($device->deviceTypeCode->value),
            'device_type_code' => $device->deviceTypeCode->value,
            'status' => $device->onlineStatus->value,
            'status_text' => $this->toStatusText($device->onlineStatus->value),
            'room_id' => $binding?->roomId,
            'carport_id' => $binding?->roomId,
            'room_name' => $binding?->roomId ? $this->findRoomName((int) $binding->roomId) : '',
            'carport_name' => $binding?->roomId ? $this->findRoomName((int) $binding->roomId) : '',
            'category_code' => $this->categoryCode($device->deviceTypeCode->value),
            'detail_text' => $this->buildDetailText($metadata),
            'source' => 'new_truth',
        ];
    }

    private function findRoomName(int $roomId): string
    {
        return (string) (DB::table('rooms')->where('id', $roomId)->value('name') ?? ('Room #' . $roomId));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findLegacyMonitorById(int $deviceId): ?array
    {
        $row = DB::connection('legacy_mysql')
            ->table('hy_store_jiankong')
            ->where('id', $deviceId)
            ->first();

        if ($row === null) {
            return null;
        }

        $record = (array) $row;
        $record['platform'] = $this->extractLegacyMonitorPlatform($record);
        $record['deviceSerial'] = (string) ($record['deviceSerial'] ?? $record['device_serial'] ?? '');
        $record['channelNo'] = max(1, (int) ($record['channelNo'] ?? $record['channel_no'] ?? 1));

        return $record;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractLegacyMonitorPlatform(array $row): string
    {
        $platform = trim((string) ($row['platform'] ?? ''));
        if ($platform !== '') {
            return strtolower($platform);
        }

        $remark = trim((string) ($row['remark'] ?? ''));
        if ($remark !== '' && str_starts_with($remark, '{')) {
            $parsed = json_decode($remark, true);
            if (is_array($parsed) && !empty($parsed['platform'])) {
                return strtolower(trim((string) $parsed['platform']));
            }
        }

        return 'legacy';
    }

    /**
     * @param array<string, mixed> $row
     */
    private function resolveLegacyMonitorRoomId(int $storeId, array $row): ?int
    {
        $deskId = (int) ($row['desk_id'] ?? 0);
        if ($deskId > 0) {
            $direct = DB::connection('legacy_mysql')
                ->table('hy_carport')
                ->where('store_id', $storeId)
                ->where(function ($query) use ($deskId): void {
                    $query->where('id', $deskId)
                        ->orWhere('sort', $deskId);
                })
                ->value('id');

            if ($direct !== null) {
                return (int) $direct;
            }
        }

        $monitorName = trim((string) ($row['name'] ?? ''));
        if ($monitorName !== '') {
            $matched = DB::connection('legacy_mysql')
                ->table('hy_carport')
                ->where('store_id', $storeId)
                ->where('carport_name', $monitorName)
                ->value('id');

            if ($matched !== null) {
                return (int) $matched;
            }
        }

        return null;
    }

    private function findLegacyRoomName(int $roomId): string
    {
        return (string) (DB::connection('legacy_mysql')
            ->table('hy_carport')
            ->where('id', $roomId)
            ->value('carport_name') ?? ('Room #' . $roomId));
    }

    /**
     * @param list<string> $deviceTypeCodes
     */
    private function resolveDeviceIdForRoom(int $roomId, int $storeId, array $deviceTypeCodes): int
    {
        if ($roomId > 0) {
            $deviceId = DB::table('device_binds')
                ->join('devices', 'devices.id', '=', 'device_binds.device_id')
                ->where('device_binds.active_flag', 1)
                ->where('device_binds.room_id', $roomId)
                ->whereIn('devices.device_type_code', $deviceTypeCodes)
                ->orderBy('devices.id')
                ->value('devices.id');

            if (is_numeric($deviceId)) {
                return (int) $deviceId;
            }
        }

        if ($storeId > 0) {
            $deviceId = DB::table('devices')
                ->where('store_id', $storeId)
                ->whereIn('device_type_code', $deviceTypeCodes)
                ->orderBy('id')
                ->value('id');

            if (is_numeric($deviceId)) {
                return (int) $deviceId;
            }
        }

        return 0;
    }

        private function toStatusText(string $status): string
    {
        return match (strtoupper($status)) {
            'ONLINE' => '在线',
            'OFFLINE' => '离线',
            'UNKNOWN' => '未知',
            'ACTIVE' => '启用',
            'DISABLED' => '停用',
            default => $status,
        };
    }
private function categoryCode(string $deviceTypeCode): string
    {
        return match ($deviceTypeCode) {
            DeviceTypeCode::CAMERA_MONITOR->value => 'video',
            DeviceTypeCode::DOOR_LOCK->value,
            DeviceTypeCode::CUPBOARD_DOOR->value => 'access',
            default => 'device',
        };
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function buildDetailText(array $metadata): string
    {
        foreach (['remark', 'lock_sn', 'serial_no', 'device_sn', 'channel_no', 'brand'] as $key) {
            $value = $metadata[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }

            if (is_numeric($value)) {
                return (string) $value;
            }
        }

        return '暂无补充信息';
    }
    private function deviceTypeText(string $deviceTypeCode): string
    {
        return match ($deviceTypeCode) {
            DeviceTypeCode::DOOR_LOCK->value => '门锁',
            DeviceTypeCode::CUPBOARD_DOOR->value => '柜门',
            DeviceTypeCode::CUPBOARD_CABINET->value => '控电箱',
            DeviceTypeCode::CAMERA_MONITOR->value => '监控',
            DeviceTypeCode::AIR_CONDITIONER->value => '空调',
            DeviceTypeCode::LIGHT_GENERAL->value => '灯光',
            DeviceTypeCode::LIGHT_AMBIENT->value => '氛围灯',
            DeviceTypeCode::SOCKET->value => '插座',
            DeviceTypeCode::PUBLIC_CONTROL_PANEL->value => '投影/控制器',
            default => '设备',
        };
    }
private function legacyTypeByCode(string $deviceTypeCode): int
    {
        return match ($deviceTypeCode) {
            DeviceTypeCode::AIR_CONDITIONER->value => 3,
            DeviceTypeCode::DOOR_LOCK->value => 4,
            DeviceTypeCode::PUBLIC_CONTROL_PANEL->value => 5,
            DeviceTypeCode::CAMERA_MONITOR->value => 6,
            DeviceTypeCode::CUPBOARD_CABINET->value => 7,
            DeviceTypeCode::CUPBOARD_DOOR->value => 8,
            DeviceTypeCode::LIGHT_GENERAL->value => 2,
            DeviceTypeCode::LIGHT_AMBIENT->value => 13,
            DeviceTypeCode::SOCKET->value => 12,
            default => 0,
        };
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function ensureProtocolForScene(string $scene, array $payload): \App\Modules\Device\Domain\Entities\DeviceProtocol
    {
        return $this->protocolRepository->save(new \App\Modules\Device\Domain\Entities\DeviceProtocol(
            id: null,
            protocolNo: 'DPT-' . strtoupper(substr(md5($scene . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), 0, 12)),
            name: ucfirst($scene) . ' Protocol',
            protocolType: match ($scene) {
                'monitor' => 'ezviz',
                default => 'mqtt',
            },
            protocolProfileCode: match ($scene) {
                'access' => \App\Modules\Device\Domain\Enums\ProtocolProfileCode::LOW_DEVICE_BOX,
                'monitor' => \App\Modules\Device\Domain\Enums\ProtocolProfileCode::HIKVISION_EZVIZ,
                default => \App\Modules\Device\Domain\Enums\ProtocolProfileCode::MQTT_STANDARD,
            },
            gatewayTypeCode: match ($scene) {
                'monitor' => \App\Modules\Device\Domain\Enums\GatewayTypeCode::HIKVISION_EZVIZ,
                'access' => \App\Modules\Device\Domain\Enums\GatewayTypeCode::CUPBOARD_CONTROLLER,
                default => \App\Modules\Device\Domain\Enums\GatewayTypeCode::MQTT,
            },
            enabledFlag: true,
            config: [
                'scene' => $scene,
            ],
            metadata: [
                'scene' => $scene,
            ],
        ));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function deviceTypeCodeByScene(string $scene, array $payload): \App\Modules\Device\Domain\Enums\DeviceTypeCode
    {
        return match ($scene) {
            'access' => DeviceTypeCode::DOOR_LOCK,
            'monitor' => DeviceTypeCode::CAMERA_MONITOR,
            'public' => match ((int) ($payload['type'] ?? 0)) {
                3 => DeviceTypeCode::AIR_CONDITIONER,
                12 => DeviceTypeCode::SOCKET,
                13, 14 => DeviceTypeCode::LIGHT_AMBIENT,
                default => DeviceTypeCode::PUBLIC_CONTROL_PANEL,
            },
            default => DeviceTypeCode::UNKNOWN,
        };
    }

    private function deviceKindByCode(\App\Modules\Device\Domain\Enums\DeviceTypeCode $typeCode, bool $roomScoped): \App\Modules\Device\Domain\Enums\DeviceKind
    {
        return match ($typeCode) {
            DeviceTypeCode::CAMERA_MONITOR => \App\Modules\Device\Domain\Enums\DeviceKind::MONITOR,
            DeviceTypeCode::CUPBOARD_CABINET => \App\Modules\Device\Domain\Enums\DeviceKind::STORAGE_DEVICE,
            DeviceTypeCode::CUPBOARD_DOOR => \App\Modules\Device\Domain\Enums\DeviceKind::STORAGE_SLOT,
            default => $roomScoped
                ? \App\Modules\Device\Domain\Enums\DeviceKind::ROOM_DEVICE
                : \App\Modules\Device\Domain\Enums\DeviceKind::PUBLIC_DEVICE,
        };
    }

    private function deviceTypeByCode(\App\Modules\Device\Domain\Enums\DeviceTypeCode $typeCode): \App\Modules\Device\Domain\Enums\DeviceType
    {
        return match ($typeCode) {
            DeviceTypeCode::DOOR_LOCK => \App\Modules\Device\Domain\Enums\DeviceType::ACCESS_CONTROL,
            DeviceTypeCode::CAMERA_MONITOR => \App\Modules\Device\Domain\Enums\DeviceType::MONITORING,
            DeviceTypeCode::AIR_CONDITIONER => \App\Modules\Device\Domain\Enums\DeviceType::ENVIRONMENT,
            DeviceTypeCode::LIGHT_GENERAL,
            DeviceTypeCode::LIGHT_AMBIENT => \App\Modules\Device\Domain\Enums\DeviceType::LIGHTING,
            DeviceTypeCode::SOCKET,
            DeviceTypeCode::PUBLIC_CONTROL_PANEL => \App\Modules\Device\Domain\Enums\DeviceType::POWER,
            DeviceTypeCode::CUPBOARD_CABINET,
            DeviceTypeCode::CUPBOARD_DOOR => \App\Modules\Device\Domain\Enums\DeviceType::STORAGE,
            default => \App\Modules\Device\Domain\Enums\DeviceType::UNKNOWN,
        };
    }

    /**
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function mergeMetadata(array $existing, array $payload, string $scene): array
    {
        return array_filter($existing + [
            'scene' => $scene,
            'lock_type' => $payload['lock_type'] ?? null,
            'prd_type' => $payload['prd_type'] ?? null,
            'access_qr' => $payload['access_qr'] ?? null,
            'is_pub' => $payload['is_pub'] ?? null,
            'is_ai' => $payload['is_ai'] ?? null,
            'led_is_bluetooth' => $payload['led_is_bluetooth'] ?? null,
            'ktbl_prd_id' => $payload['ktbl_prd_id'] ?? null,
            'ktbl_dev_name' => $payload['ktbl_dev_name'] ?? null,
            'is_ktbl_only' => $payload['is_ktbl_only'] ?? null,
            'ktbl_type' => $payload['ktbl_type'] ?? null,
        ], static fn ($value): bool => $value !== null && $value !== '');
    }
}
