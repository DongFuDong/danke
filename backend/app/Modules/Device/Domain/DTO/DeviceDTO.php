<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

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

final readonly class DeviceDTO
{
    /**
     * @param list<array<string, mixed>> $bindings
     * @param list<array<string, mixed>> $capabilities
     * @param list<array<string, mixed>> $configs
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
        public OnlineStatus $onlineStatus = OnlineStatus::UNKNOWN,
        public HealthStatus $healthStatus = HealthStatus::UNKNOWN,
        public SwitchStatus $switchStatus = SwitchStatus::UNKNOWN,
        public StateConfidence $stateConfidence = StateConfidence::LOW,
        public ?int $storeId = null,
        public ?int $gatewayId = null,
        public ?int $gatewayDeviceId = null,
        public ?int $deviceProtocolId = null,
        public ?int $currentRoomId = null,
        public array $bindings = [],
        public array $capabilities = [],
        public array $configs = [],
        public string $source = 'new_truth',
        public ?string $legacySourceTable = null,
        public array $metadata = [],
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
            'online_status' => $this->onlineStatus->value,
            'health_status' => $this->healthStatus->value,
            'switch_status' => $this->switchStatus->value,
            'state_confidence' => $this->stateConfidence->value,
            'store_id' => $this->storeId,
            'gateway_id' => $this->gatewayId,
            'gateway_device_id' => $this->gatewayDeviceId,
            'device_protocol_id' => $this->deviceProtocolId,
            'current_room_id' => $this->currentRoomId,
            'bindings' => $this->bindings,
            'capabilities' => $this->capabilities,
            'configs' => $this->configs,
            'source' => $this->source,
            'legacy_source_table' => $this->legacySourceTable,
            'metadata' => $this->metadata,
        ];
    }
}
