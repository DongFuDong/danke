<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceCapability;
use App\Modules\Device\Domain\Entities\DeviceConfig;
use App\Modules\Device\Domain\Entities\DeviceGateway;

final readonly class DeviceCommandContext
{
    /**
     * @param list<DeviceCapability> $capabilities
     * @param list<DeviceConfig> $configs
     * @param array<string, mixed> $resolvedConfig
     */
    public function __construct(
        public DeviceCommandRequest $request,
        public Device $device,
        public ?DeviceGateway $gateway,
        public array $capabilities = [],
        public array $configs = [],
        public array $resolvedConfig = [],
        public string $idempotencyKey = '',
        public string $commandNo = '',
        public string $protocolProfileCode = 'none',
        public ?string $protocolType = null,
        public ?string $controlPathCode = null,
    ) {
    }
}
