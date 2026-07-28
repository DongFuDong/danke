<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\GatewayType;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;

final readonly class DeviceGateway
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public string $gatewayNo,
        public string $name,
        public GatewayType $gatewayType = GatewayType::NONE,
        public GatewayTypeCode $gatewayTypeCode = GatewayTypeCode::NONE,
        public DeviceStatus $status = DeviceStatus::ACTIVE,
        public ProtocolProfileCode $protocolProfileCode = ProtocolProfileCode::NONE,
        public ?string $externalGatewayId = null,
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
            'gateway_no' => $this->gatewayNo,
            'name' => $this->name,
            'gateway_type' => $this->gatewayType->value,
            'gateway_type_code' => $this->gatewayTypeCode->value,
            'status' => $this->status->value,
            'protocol_profile_code' => $this->protocolProfileCode->value,
            'external_gateway_id' => $this->externalGatewayId,
            'metadata' => $this->metadata,
        ];
    }
}
