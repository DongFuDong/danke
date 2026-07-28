<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use Illuminate\Support\Facades\DB;

class EloquentDeviceRepository implements DeviceRepositoryInterface
{
    public function upsert(Device $device): Device
    {
        $payload = [
            'device_no' => $device->deviceNo,
            'name' => $device->name,
            'store_id' => $device->storeId,
            'device_kind' => $device->deviceKind->value,
            'device_type' => $device->deviceType->value,
            'device_type_code' => $device->deviceTypeCode->value,
            'status' => $device->status->value,
            'online_status' => $device->onlineStatus->value,
            'gateway_type_code' => $device->gatewayTypeCode->value,
            'protocol_profile_code' => $device->protocolProfileCode->value,
            'device_protocol_id' => $device->deviceProtocolId,
            'gateway_id' => $device->gatewayId,
            'gateway_device_id' => $device->gatewayDeviceId,
            'serial_no' => $device->serialNo,
            'external_device_id' => $device->externalDeviceId,
            'metadata' => json_encode($device->metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ];

        if ($device->id === null) {
            $payload['created_at'] = now();
            $id = (int) DB::table('devices')->insertGetId($payload);

            return $this->findById($id) ?? $device;
        }

        DB::table('devices')
            ->where('id', $device->id)
            ->update($payload);

        return $this->findById($device->id) ?? $device;
    }

    public function findById(int $id): ?Device
    {
        $row = DB::table('devices')->where('id', $id)->first();

        return $row ? $this->map($row) : null;
    }

    public function findByDeviceNo(string $deviceNo): ?Device
    {
        $row = DB::table('devices')->where('device_no', $deviceNo)->first();

        return $row ? $this->map($row) : null;
    }

    /**
     * @return list<Device>
     */
    public function all(): array
    {
        return array_map(
            fn (object $row): Device => $this->map($row),
            DB::table('devices')->orderBy('id')->get()->all()
        );
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<Device>
     */
    public function search(array $filters = []): array
    {
        $query = DB::table('devices')->orderBy('id');

        if (isset($filters['store_id']) && $filters['store_id'] !== '') {
            $query->where('store_id', (int) $filters['store_id']);
        }

        if (isset($filters['device_type_code']) && $filters['device_type_code'] !== '') {
            $query->where('device_type_code', (string) $filters['device_type_code']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (string) $filters['status']);
        }

        if (isset($filters['online_status']) && $filters['online_status'] !== '') {
            $query->where('online_status', (string) $filters['online_status']);
        }

        return array_map(
            fn (object $row): Device => $this->map($row),
            $query->get()->all()
        );
    }

    public function updateOnlineStatus(int $deviceId, OnlineStatus $onlineStatus): void
    {
        DB::table('devices')
            ->where('id', $deviceId)
            ->update([
                'online_status' => $onlineStatus->value,
                'updated_at' => now(),
            ]);
    }

    private function map(object $row): Device
    {
        return new Device(
            id: (int) $row->id,
            deviceNo: (string) $row->device_no,
            name: (string) $row->name,
            deviceKind: DeviceKind::tryFrom((string) $row->device_kind) ?? DeviceKind::UNKNOWN,
            deviceType: DeviceType::tryFrom((string) $row->device_type) ?? DeviceType::UNKNOWN,
            deviceTypeCode: DeviceTypeCode::tryFrom((string) $row->device_type_code) ?? DeviceTypeCode::UNKNOWN,
            status: DeviceStatus::tryFrom((string) $row->status) ?? DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::tryFrom((string) $row->gateway_type_code) ?? GatewayTypeCode::NONE,
            protocolProfileCode: ProtocolProfileCode::tryFrom((string) $row->protocol_profile_code) ?? ProtocolProfileCode::NONE,
            gatewayId: $row->gateway_id !== null ? (int) $row->gateway_id : null,
            gatewayDeviceId: $row->gateway_device_id !== null ? (int) $row->gateway_device_id : null,
            serialNo: $row->serial_no !== null ? (string) $row->serial_no : null,
            externalDeviceId: $row->external_device_id !== null ? (string) $row->external_device_id : null,
            metadata: is_string($row->metadata) ? json_decode($row->metadata, true, 512, JSON_THROW_ON_ERROR) : [],
            storeId: $row->store_id !== null ? (int) $row->store_id : null,
            deviceProtocolId: $row->device_protocol_id !== null ? (int) $row->device_protocol_id : null,
            onlineStatus: OnlineStatus::tryFrom((string) $row->online_status) ?? OnlineStatus::UNKNOWN,
        );
    }
}
