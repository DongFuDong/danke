<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\DTO\DeviceDTO;
use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\HealthStatus;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use App\Modules\Device\Domain\Enums\StateConfidence;
use App\Modules\Device\Domain\Enums\SwitchStatus;

class LegacyDeviceReadAdapter
{
    /**
     * @param array<string, mixed> $sources
     * @return list<DeviceDTO>
     */
    public function read(array $sources = []): array
    {
        $devices = [];

        $devices = array_merge($devices, $this->mapStoreDeviceRows($this->rows($sources['store_devices'] ?? [])));
        $devices = array_merge($devices, $this->mapStoreControlRows($this->rows($sources['store_controls'] ?? [])));
        $devices = array_merge($devices, $this->mapStoreMonitorRows($this->rows($sources['store_monitors'] ?? [])));
        $devices = array_merge($devices, $this->mapStoreJiankongRows($this->rows($sources['store_jiankongs'] ?? [])));
        $devices = array_merge($devices, $this->mapStoreCupboardDeviceRows($this->rows($sources['store_cupboard_devices'] ?? [])));
        $devices = array_merge($devices, $this->mapStoreCupboardDoorRows($this->rows($sources['store_cupboard_doors'] ?? [])));

        return $devices;
    }

    public function resolveDeviceTypeCode(int $type, int $subType = 0): DeviceTypeCode
    {
        return match ($type) {
            3 => DeviceTypeCode::AIR_CONDITIONER,
            4 => DeviceTypeCode::DOOR_LOCK,
            5 => DeviceTypeCode::PUBLIC_CONTROL_PANEL,
            9 => DeviceTypeCode::GATEWAY_K500,
            11 => DeviceTypeCode::CURTAIN,
            12 => DeviceTypeCode::SOCKET,
            13, 14 => DeviceTypeCode::LIGHT_AMBIENT,
            16 => DeviceTypeCode::LIGHT_SIGN,
            17 => DeviceTypeCode::LIGHT_CORRIDOR,
            18 => DeviceTypeCode::LIGHT_STRIP,
            19 => DeviceTypeCode::LIGHT_TUBE,
            2 => $subType === 13 || $subType === 14
                ? DeviceTypeCode::LIGHT_AMBIENT
                : DeviceTypeCode::LIGHT_GENERAL,
            default => DeviceTypeCode::UNKNOWN,
        };
    }

    public function resolveProtocolProfileCode(?int $lockType = null, ?int $type = null): ProtocolProfileCode
    {
        return match ($lockType) {
            2 => $type === 9
                ? ProtocolProfileCode::LOW_DEVICE_TIMER
                : ProtocolProfileCode::LOW_DEVICE_TIMER,
            3 => ProtocolProfileCode::LOW_DEVICE_BOX,
            4 => ProtocolProfileCode::LOW_DEVICE_CHESS_BOX,
            default => $type === 9
                ? ProtocolProfileCode::K500_RELAY
                : ProtocolProfileCode::LEGACY_DIRECT,
        };
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<DeviceDTO>
     */
    public function mapStoreDeviceRows(array $rows): array
    {
        return array_map(
            fn (array $row): DeviceDTO => $this->buildStoreDeviceDto($row, 'hy_store_device'),
            $rows
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<DeviceDTO>
     */
    public function mapStoreControlRows(array $rows): array
    {
        return array_map(function (array $row): DeviceDTO {
            $row['type'] = $this->intOrDefault($row['type'] ?? null, 5);

            return $this->buildStoreDeviceDto($row, 'hy_store_control', true);
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<DeviceDTO>
     */
    public function mapStoreMonitorRows(array $rows): array
    {
        return array_map(function (array $row): DeviceDTO {
            $gatewayTypeCode = GatewayTypeCode::K500;

            return new DeviceDTO(
                id: $this->intOrNull($row['id'] ?? null),
                deviceNo: $this->deviceNo($row, 'MONITOR-HUB'),
                name: trim((string) ($row['name'] ?? 'Store Monitor Hub')),
                deviceKind: DeviceKind::GATEWAY,
                deviceType: DeviceType::GATEWAY,
                deviceTypeCode: DeviceTypeCode::GATEWAY_K500,
                status: $this->statusFromLegacy($row['status'] ?? 1),
                gatewayTypeCode: $gatewayTypeCode,
                protocolProfileCode: ProtocolProfileCode::K500_RELAY,
                onlineStatus: $this->boolish($row['online'] ?? null) ? OnlineStatus::ONLINE : OnlineStatus::UNKNOWN,
                healthStatus: HealthStatus::UNKNOWN,
                switchStatus: SwitchStatus::UNKNOWN,
                stateConfidence: StateConfidence::LEGACY,
                source: 'legacy_adapter',
                legacySourceTable: 'hy_store_monitor',
                bindings: $this->buildBindings($row, true),
                metadata: [
                    'raw' => $row,
                ],
            );
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<DeviceDTO>
     */
    public function mapStoreJiankongRows(array $rows): array
    {
        return array_map(function (array $row): DeviceDTO {
            return new DeviceDTO(
                id: $this->intOrNull($row['id'] ?? null),
                deviceNo: $this->deviceNo($row, 'CAM'),
                name: trim((string) ($row['name'] ?? 'Store Camera')),
                deviceKind: DeviceKind::MONITOR,
                deviceType: DeviceType::MONITORING,
                deviceTypeCode: DeviceTypeCode::CAMERA_MONITOR,
                status: $this->statusFromLegacy($row['status'] ?? 1),
                gatewayTypeCode: GatewayTypeCode::HIKVISION_EZVIZ,
                protocolProfileCode: ProtocolProfileCode::HIKVISION_EZVIZ,
                onlineStatus: $this->boolish($row['online'] ?? null) ? OnlineStatus::ONLINE : OnlineStatus::UNKNOWN,
                healthStatus: HealthStatus::UNKNOWN,
                switchStatus: SwitchStatus::UNKNOWN,
                stateConfidence: StateConfidence::LEGACY,
                source: 'legacy_adapter',
                legacySourceTable: 'hy_store_jiankong',
                bindings: $this->buildBindings($row, true),
                metadata: [
                    'sn' => $row['sn'] ?? null,
                    'raw' => $row,
                ],
            );
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<DeviceDTO>
     */
    public function mapStoreCupboardDeviceRows(array $rows): array
    {
        return array_map(function (array $row): DeviceDTO {
            return new DeviceDTO(
                id: $this->intOrNull($row['id'] ?? null),
                deviceNo: $this->deviceNo($row, 'CUPBOARD'),
                name: trim((string) ($row['name'] ?? 'Cupboard Device')),
                deviceKind: DeviceKind::STORAGE_DEVICE,
                deviceType: DeviceType::STORAGE,
                deviceTypeCode: DeviceTypeCode::CUPBOARD_CABINET,
                status: $this->statusFromLegacy($row['status'] ?? 1),
                gatewayTypeCode: GatewayTypeCode::CUPBOARD_CONTROLLER,
                protocolProfileCode: ProtocolProfileCode::CUPBOARD_MULTI_CHANNEL,
                onlineStatus: OnlineStatus::UNKNOWN,
                healthStatus: HealthStatus::UNKNOWN,
                switchStatus: SwitchStatus::UNKNOWN,
                stateConfidence: StateConfidence::LEGACY,
                source: 'legacy_adapter',
                legacySourceTable: 'hy_store_cupboard_device',
                bindings: $this->buildBindings($row, true),
                metadata: [
                    'channels_num' => $row['channels_num'] ?? null,
                    'legacy_device_id' => $row['device_id'] ?? null,
                    'raw' => $row,
                ],
            );
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<DeviceDTO>
     */
    public function mapStoreCupboardDoorRows(array $rows): array
    {
        return array_map(function (array $row): DeviceDTO {
            return new DeviceDTO(
                id: $this->intOrNull($row['id'] ?? null),
                deviceNo: $this->deviceNo($row, 'CUPBOARD-DOOR'),
                name: trim((string) ($row['name'] ?? 'Cupboard Door')),
                deviceKind: DeviceKind::STORAGE_SLOT,
                deviceType: DeviceType::STORAGE,
                deviceTypeCode: DeviceTypeCode::CUPBOARD_DOOR,
                status: $this->statusFromLegacy($row['status'] ?? 1),
                gatewayTypeCode: GatewayTypeCode::CUPBOARD_CONTROLLER,
                protocolProfileCode: ProtocolProfileCode::CUPBOARD_MULTI_CHANNEL,
                onlineStatus: OnlineStatus::UNKNOWN,
                healthStatus: HealthStatus::UNKNOWN,
                switchStatus: SwitchStatus::UNKNOWN,
                stateConfidence: StateConfidence::LEGACY,
                gatewayDeviceId: $this->intOrNull($row['cupboard_device_id'] ?? null),
                source: 'legacy_adapter',
                legacySourceTable: 'hy_store_cupboard_door',
                bindings: $this->buildBindings($row, true),
                metadata: [
                    'channel_no' => $row['channel_no'] ?? null,
                    'raw' => $row,
                ],
            );
        }, $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function buildStoreDeviceDto(array $row, string $legacySourceTable, bool $publicAreaFallback = false): DeviceDTO
    {
        $type = $this->intOrDefault($row['type'] ?? null, 0);
        $subType = $this->intOrDefault($row['sub_type'] ?? $row['subType'] ?? null, 0);
        $deviceTypeCode = $this->resolveDeviceTypeCode($type, $subType);
        $deviceType = $this->deviceTypeFromCode($deviceTypeCode);
        $deviceKind = $this->deviceKindFromCode($deviceTypeCode, $publicAreaFallback, $row);
        $gatewayTypeCode = $this->gatewayTypeCodeFromRow($row, $deviceTypeCode, $legacySourceTable);
        $protocolProfileCode = $this->resolveProtocolProfileCode(
            $this->intOrNull($row['lock_type'] ?? null),
            $type,
        );

        return new DeviceDTO(
            id: $this->intOrNull($row['id'] ?? null),
            deviceNo: $this->deviceNo($row, 'DEVICE'),
            name: trim((string) ($row['name'] ?? 'Legacy Device')),
            deviceKind: $deviceKind,
            deviceType: $deviceType,
            deviceTypeCode: $deviceTypeCode,
            status: $this->statusFromLegacy($row['status'] ?? 1),
            gatewayTypeCode: $gatewayTypeCode,
            protocolProfileCode: $protocolProfileCode,
            onlineStatus: $this->onlineStatusFromRow($row),
            healthStatus: HealthStatus::UNKNOWN,
            switchStatus: $this->switchStatusFromRow($row),
            stateConfidence: StateConfidence::LEGACY,
            gatewayDeviceId: $this->intOrNull($row['gateway_device_id'] ?? $row['k500_device_id'] ?? null),
            bindings: $this->buildBindings($row, $publicAreaFallback),
            source: 'legacy_adapter',
            legacySourceTable: $legacySourceTable,
            metadata: [
                'legacy_type' => $type,
                'legacy_sub_type' => $subType,
                'lock_type' => $row['lock_type'] ?? null,
                'raw' => $row,
            ],
        );
    }

    private function deviceTypeFromCode(DeviceTypeCode $code): DeviceType
    {
        return match ($code) {
            DeviceTypeCode::DOOR_LOCK => DeviceType::ACCESS_CONTROL,
            DeviceTypeCode::AIR_CONDITIONER => DeviceType::ENVIRONMENT,
            DeviceTypeCode::LIGHT_GENERAL,
            DeviceTypeCode::LIGHT_AMBIENT,
            DeviceTypeCode::LIGHT_SIGN,
            DeviceTypeCode::LIGHT_CORRIDOR,
            DeviceTypeCode::LIGHT_STRIP,
            DeviceTypeCode::LIGHT_TUBE => DeviceType::LIGHTING,
            DeviceTypeCode::SOCKET,
            DeviceTypeCode::CURTAIN,
            DeviceTypeCode::PUBLIC_CONTROL_PANEL => DeviceType::POWER,
            DeviceTypeCode::GATEWAY_K500 => DeviceType::GATEWAY,
            DeviceTypeCode::CAMERA_MONITOR => DeviceType::MONITORING,
            DeviceTypeCode::CUPBOARD_CABINET,
            DeviceTypeCode::CUPBOARD_DOOR => DeviceType::STORAGE,
            default => DeviceType::UNKNOWN,
        };
    }

    /**
     * @param array<string, mixed> $row
     */
    private function deviceKindFromCode(
        DeviceTypeCode $code,
        bool $publicAreaFallback,
        array $row
    ): DeviceKind {
        return match ($code) {
            DeviceTypeCode::GATEWAY_K500 => DeviceKind::GATEWAY,
            DeviceTypeCode::CAMERA_MONITOR => DeviceKind::MONITOR,
            DeviceTypeCode::CUPBOARD_CABINET => DeviceKind::STORAGE_DEVICE,
            DeviceTypeCode::CUPBOARD_DOOR => DeviceKind::STORAGE_SLOT,
            default => $this->hasRoomBinding($row)
                ? DeviceKind::ROOM_DEVICE
                : ($publicAreaFallback ? DeviceKind::PUBLIC_DEVICE : DeviceKind::UNKNOWN),
        };
    }

    /**
     * @param array<string, mixed> $row
     */
    private function gatewayTypeCodeFromRow(
        array $row,
        DeviceTypeCode $code,
        string $legacySourceTable
    ): GatewayTypeCode {
        if ($legacySourceTable === 'hy_store_jiankong') {
            return GatewayTypeCode::HIKVISION_EZVIZ;
        }

        if ($legacySourceTable === 'hy_store_cupboard_device' || $legacySourceTable === 'hy_store_cupboard_door') {
            return GatewayTypeCode::CUPBOARD_CONTROLLER;
        }

        if ($code === DeviceTypeCode::GATEWAY_K500 || $this->intOrNull($row['k500_device_id'] ?? null) !== null) {
            return GatewayTypeCode::K500;
        }

        if ($this->intOrDefault($row['lock_type'] ?? null, 1) > 1) {
            return GatewayTypeCode::LEGACY_LOCK;
        }

        return GatewayTypeCode::MQTT;
    }

    /**
     * @param array<string, mixed> $row
     * @return list<array<string, mixed>>
     */
    private function buildBindings(array $row, bool $publicAreaFallback = false): array
    {
        $bindings = [];
        $storeId = $this->intOrNull($row['store_id'] ?? null);

        if ($storeId !== null) {
            $bindings[] = [
                'binding_type' => 'store',
                'store_id' => $storeId,
                'room_id' => null,
                'public_area_code' => null,
            ];
        }

        $roomIds = [];
        $carportId = $this->intOrNull($row['carport_id'] ?? null);
        if ($carportId !== null) {
            $roomIds[] = $carportId;
        }

        foreach ($this->splitIds($row['carport_ids'] ?? null) as $roomId) {
            $roomIds[] = $roomId;
        }

        $roomIds = array_values(array_unique($roomIds));
        foreach ($roomIds as $roomId) {
            $bindings[] = [
                'binding_type' => 'room',
                'store_id' => $storeId,
                'room_id' => $roomId,
                'public_area_code' => null,
            ];
        }

        if ($roomIds === [] && $publicAreaFallback) {
            $bindings[] = [
                'binding_type' => 'public_area',
                'store_id' => $storeId,
                'room_id' => null,
                'public_area_code' => (string) ($row['public_area_code'] ?? 'public_area'),
            ];
        }

        return $bindings;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter(
            $rows,
            static fn (mixed $row): bool => is_array($row)
        ));
    }

    /**
     * @return list<int>
     */
    private function splitIds(mixed $value): array
    {
        if (is_string($value)) {
            $parts = preg_split('/\s*,\s*/', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            return array_values(array_filter(array_map(
                fn (string $part): ?int => $this->intOrNull($part),
                $parts
            )));
        }

        if (is_array($value)) {
            return array_values(array_filter(array_map(
                fn (mixed $item): ?int => $this->intOrNull($item),
                $value
            )));
        }

        return [];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hasRoomBinding(array $row): bool
    {
        return $this->intOrNull($row['carport_id'] ?? null) !== null
            || $this->splitIds($row['carport_ids'] ?? null) !== [];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function deviceNo(array $row, string $prefix): string
    {
        $candidate = trim((string) (
            $row['device_no']
            ?? $row['device_sn']
            ?? $row['sn']
            ?? $row['lock_sn']
            ?? $row['lock_no']
            ?? ''
        ));

        if ($candidate !== '') {
            return $candidate;
        }

        return sprintf('%s-%s', $prefix, (string) ($row['id'] ?? 'legacy'));
    }

    private function statusFromLegacy(mixed $value): DeviceStatus
    {
        return $this->boolish($value)
            ? DeviceStatus::ACTIVE
            : DeviceStatus::DISABLED;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function onlineStatusFromRow(array $row): OnlineStatus
    {
        if ($this->boolish($row['online'] ?? null) || $this->boolish($row['is_online'] ?? null)) {
            return OnlineStatus::ONLINE;
        }

        if (($row['status'] ?? null) === 0 || ($row['online'] ?? null) === 'offline') {
            return OnlineStatus::OFFLINE;
        }

        return OnlineStatus::UNKNOWN;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function switchStatusFromRow(array $row): SwitchStatus
    {
        $value = strtolower(trim((string) ($row['on_off'] ?? $row['switch_status'] ?? '')));

        return match ($value) {
            '1', 'on', 'open', 'opened' => SwitchStatus::ON,
            '0', 'off', 'close', 'closed' => SwitchStatus::OFF,
            default => SwitchStatus::UNKNOWN,
        };
    }

    private function boolish(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'online'], true);
    }

    private function intOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    private function intOrDefault(mixed $value, int $default): int
    {
        return $this->intOrNull($value) ?? $default;
    }
}
