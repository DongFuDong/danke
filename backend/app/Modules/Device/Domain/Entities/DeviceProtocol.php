<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;

final readonly class DeviceProtocol
{
    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public string $protocolNo,
        public string $name,
        public string $protocolType,
        public ProtocolProfileCode $protocolProfileCode = ProtocolProfileCode::NONE,
        public GatewayTypeCode $gatewayTypeCode = GatewayTypeCode::NONE,
        public bool $enabledFlag = true,
        public array $config = [],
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
            'protocol_no' => $this->protocolNo,
            'name' => $this->name,
            'protocol_type' => $this->protocolType,
            'protocol_profile_code' => $this->protocolProfileCode->value,
            'gateway_type_code' => $this->gatewayTypeCode->value,
            'enabled_flag' => $this->enabledFlag,
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }
}
