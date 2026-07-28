<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Support\AdapterResolver;
use App\Modules\Device\Application\Support\ProtocolPayloadBuilder;
use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

class CommandDispatcher
{
    public function __construct(
        private readonly AdapterResolver $adapterResolver,
        private readonly ProtocolPayloadBuilder $payloadBuilder,
    ) {
    }

    public function dispatch(DeviceCommandContext $context): ProtocolDispatchResult
    {
        $adapter = $this->adapterResolver->resolve($context);
        $payload = $this->payloadBuilder->build($context);
        $envelope = $adapter->buildEnvelope($context);

        $finalEnvelope = new \App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope(
            adapterCode: $envelope->adapterCode,
            commandNo: $envelope->commandNo,
            commandType: $envelope->commandType,
            payload: $payload + $envelope->payload,
            transportOptions: $envelope->transportOptions,
        );

        return $adapter->dispatch($finalEnvelope);
    }
}
