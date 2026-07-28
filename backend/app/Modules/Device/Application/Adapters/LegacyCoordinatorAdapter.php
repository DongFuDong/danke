<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

class LegacyCoordinatorAdapter extends AbstractProtocolAdapter
{
    public function adapterCode(): string
    {
        return 'legacy_coordinator_adapter';
    }

    public function supports(DeviceCommandContext $context): bool
    {
        return $context->protocolProfileCode === 'low_device_timer'
            || $context->protocolProfileCode === 'low_device_box'
            || $context->protocolProfileCode === 'low_device_chess_box'
            || $context->controlPathCode === 'legacy_coordinator';
    }

    public function dispatch(\App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope $envelope): ProtocolDispatchResult
    {
        return $this->accepted(
            status: 'legacy_queue_accepted',
            endpoint: 'legacy://instruct/quick-create',
        );
    }
}
