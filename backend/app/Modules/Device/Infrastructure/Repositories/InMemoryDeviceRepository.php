<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Enums\OnlineStatus;

class InMemoryDeviceRepository implements DeviceRepositoryInterface
{
    /**
     * @var array<int, Device>
     */
    private array $devices = [];

    private int $nextId = 1;

    public function upsert(Device $device): Device
    {
        $existing = $device->id !== null
            ? $this->findById($device->id)
            : $this->findByDeviceNo($device->deviceNo);

        $persisted = new Device(
            id: $existing?->id ?? $device->id ?? $this->nextId++,
            deviceNo: $device->deviceNo,
            name: $device->name,
            deviceKind: $device->deviceKind,
            deviceType: $device->deviceType,
            deviceTypeCode: $device->deviceTypeCode,
            status: $device->status,
            gatewayTypeCode: $device->gatewayTypeCode,
            protocolProfileCode: $device->protocolProfileCode,
            gatewayId: $device->gatewayId,
            gatewayDeviceId: $device->gatewayDeviceId,
            serialNo: $device->serialNo,
            externalDeviceId: $device->externalDeviceId,
            metadata: $device->metadata,
            storeId: $device->storeId,
            deviceProtocolId: $device->deviceProtocolId,
            onlineStatus: $device->onlineStatus ?? OnlineStatus::UNKNOWN,
        );

        $this->devices[$persisted->id ?? 0] = $persisted;

        return $persisted;
    }

    public function findById(int $id): ?Device
    {
        return $this->devices[$id] ?? null;
    }

    public function findByDeviceNo(string $deviceNo): ?Device
    {
        foreach ($this->devices as $device) {
            if ($device->deviceNo === $deviceNo) {
                return $device;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_values($this->devices);
    }

    public function search(array $filters = []): array
    {
        return array_values(array_filter($this->devices, static function (Device $device) use ($filters): bool {
            if (isset($filters['store_id']) && $filters['store_id'] !== '' && (int) $filters['store_id'] !== (int) ($device->storeId ?? 0)) {
                return false;
            }

            if (isset($filters['device_type_code']) && $filters['device_type_code'] !== '' && (string) $filters['device_type_code'] !== $device->deviceTypeCode->value) {
                return false;
            }

            if (isset($filters['status']) && $filters['status'] !== '' && (string) $filters['status'] !== $device->status->value) {
                return false;
            }

            if (isset($filters['online_status']) && $filters['online_status'] !== '' && (string) $filters['online_status'] !== $device->onlineStatus->value) {
                return false;
            }

            return true;
        }));
    }

    public function updateOnlineStatus(int $deviceId, OnlineStatus $onlineStatus): void
    {
        $device = $this->devices[$deviceId] ?? null;
        if ($device === null) {
            return;
        }

        $this->devices[$deviceId] = new Device(
            id: $device->id,
            deviceNo: $device->deviceNo,
            name: $device->name,
            deviceKind: $device->deviceKind,
            deviceType: $device->deviceType,
            deviceTypeCode: $device->deviceTypeCode,
            status: $device->status,
            gatewayTypeCode: $device->gatewayTypeCode,
            protocolProfileCode: $device->protocolProfileCode,
            gatewayId: $device->gatewayId,
            gatewayDeviceId: $device->gatewayDeviceId,
            serialNo: $device->serialNo,
            externalDeviceId: $device->externalDeviceId,
            metadata: $device->metadata,
            storeId: $device->storeId,
            deviceProtocolId: $device->deviceProtocolId,
            onlineStatus: $onlineStatus,
        );
    }
}
