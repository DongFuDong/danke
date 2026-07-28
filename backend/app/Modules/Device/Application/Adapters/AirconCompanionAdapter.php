<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

class AirconCompanionAdapter extends AbstractProtocolAdapter
{
    public function adapterCode(): string
    {
        return 'aircon_companion_adapter';
    }

    public function supports(DeviceCommandContext $context): bool
    {
        return $context->controlPathCode === 'aircon_companion'
            || $context->device->deviceTypeCode->value === 'air_conditioner';
    }

    public function dispatch(\App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope $envelope): ProtocolDispatchResult
    {
        return $this->accepted(
            status: 'aircon_command_accepted',
            endpoint: 'https://aircon.vendor/command',
        );
    }
}
