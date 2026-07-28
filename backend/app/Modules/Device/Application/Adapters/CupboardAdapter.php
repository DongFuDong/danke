<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

class CupboardAdapter extends AbstractProtocolAdapter
{
    public function adapterCode(): string
    {
        return 'cupboard_adapter';
    }

    public function supports(DeviceCommandContext $context): bool
    {
        return $context->controlPathCode === 'cupboard'
            || in_array($context->device->deviceTypeCode->value, ['cupboard_cabinet', 'cupboard_door'], true);
    }

    public function dispatch(\App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope $envelope): ProtocolDispatchResult
    {
        return $this->accepted(
            status: 'cupboard_command_accepted',
            endpoint: 'legacy://cupboard/doorCtrl',
        );
    }
}
