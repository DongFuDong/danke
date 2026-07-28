<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

class K500Adapter extends AbstractProtocolAdapter
{
    public function adapterCode(): string
    {
        return 'k500_adapter';
    }

    public function supports(DeviceCommandContext $context): bool
    {
        return $context->protocolProfileCode === 'k500_relay'
            || $context->protocolType === 'k500'
            || $context->device->gatewayTypeCode->value === 'k500';
    }

    public function buildEnvelope(DeviceCommandContext $context): ProtocolDispatchEnvelope
    {
        return new ProtocolDispatchEnvelope(
            adapterCode: $this->adapterCode(),
            commandNo: $context->commandNo,
            commandType: $context->request->commandType,
            payload: [
                'transport_topic' => sprintf('k500/%s/command', $context->device->deviceNo),
            ],
            transportOptions: [
                'protocol' => 'mqtt',
            ],
        );
    }

    public function dispatch(ProtocolDispatchEnvelope $envelope): ProtocolDispatchResult
    {
        return $this->accepted(
            status: 'mqtt_accepted',
            topic: (string) ($envelope->payload['transport_topic'] ?? 'k500/unknown'),
        );
    }
}
