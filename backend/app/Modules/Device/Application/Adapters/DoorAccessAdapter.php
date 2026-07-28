<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

class DoorAccessAdapter extends AbstractProtocolAdapter
{
    public function adapterCode(): string
    {
        return 'door_access_adapter';
    }

    public function supports(DeviceCommandContext $context): bool
    {
        return $context->controlPathCode === 'door_access'
            || $context->device->deviceTypeCode->value === 'door_lock';
    }

    public function dispatch(\App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope $envelope): ProtocolDispatchResult
    {
        return $this->accepted(
            status: 'door_access_accepted',
            endpoint: 'https://door-access.vendor/dispatch',
        );
    }
}
