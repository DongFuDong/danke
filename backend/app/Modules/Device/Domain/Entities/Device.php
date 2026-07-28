<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;

final readonly class Device
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public string $deviceNo,
        public string $name,
        public DeviceKind $deviceKind = DeviceKind::UNKNOWN,
        public DeviceType $deviceType = DeviceType::UNKNOWN,
        public DeviceTypeCode $deviceTypeCode = DeviceTypeCode::UNKNOWN,
        public DeviceStatus $status = DeviceStatus::ACTIVE,
        public GatewayTypeCode $gatewayTypeCode = GatewayTypeCode::NONE,
        public ProtocolProfileCode $protocolProfileCode = ProtocolProfileCode::NONE,
        public ?int $gatewayId = null,
        public ?int $gatewayDeviceId = null,
        public ?string $serialNo = null,
        public ?string $externalDeviceId = null,
        public array $metadata = [],
        public ?int $storeId = null,
        public ?int $deviceProtocolId = null,
        public OnlineStatus $onlineStatus = OnlineStatus::UNKNOWN,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'device_no' => $this->deviceNo,
            'name' => $this->name,
            'device_kind' => $this->deviceKind->value,
            'device_type' => $this->deviceType->value,
            'device_type_code' => $this->deviceTypeCode->value,
            'status' => $this->status->value,
            'gateway_type_code' => $this->gatewayTypeCode->value,
            'protocol_profile_code' => $this->protocolProfileCode->value,
            'gateway_id' => $this->gatewayId,
            'gateway_device_id' => $this->gatewayDeviceId,
            'serial_no' => $this->serialNo,
            'external_device_id' => $this->externalDeviceId,
            'store_id' => $this->storeId,
            'device_protocol_id' => $this->deviceProtocolId,
            'online_status' => $this->onlineStatus->value,
            'metadata' => $this->metadata,
        ];
    }
}
