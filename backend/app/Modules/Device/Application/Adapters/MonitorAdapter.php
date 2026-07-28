<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

class MonitorAdapter extends AbstractProtocolAdapter
{
    public function adapterCode(): string
    {
        return 'monitor_adapter';
    }

    public function supports(DeviceCommandContext $context): bool
    {
        return $context->controlPathCode === 'monitor'
            || $context->device->deviceTypeCode->value === 'camera_monitor';
    }

    public function dispatch(\App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope $envelope): ProtocolDispatchResult
    {
        return $this->accepted(
            status: 'monitor_command_accepted',
            endpoint: 'https://monitor.vendor/api',
        );
    }
}
