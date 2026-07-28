<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Domain\Contracts\DeviceProtocolAdapterInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

abstract class AbstractProtocolAdapter implements DeviceProtocolAdapterInterface
{
    public function buildEnvelope(DeviceCommandContext $context): ProtocolDispatchEnvelope
    {
        return new ProtocolDispatchEnvelope(
            adapterCode: $this->adapterCode(),
            commandNo: $context->commandNo,
            commandType: $context->request->commandType,
            payload: [
                'adapter_code' => $this->adapterCode(),
            ],
            transportOptions: [
                'dispatch_mode' => $context->request->dispatchMode,
            ],
        );
    }

    protected function accepted(
        string $status,
        ?string $topic = null,
        ?string $endpoint = null,
    ): ProtocolDispatchResult {
        return new ProtocolDispatchResult(
            acceptedByTransport: true,
            transportStatus: $status,
            vendorRequestNo: $this->adapterCode() . '-req',
            messageId: $this->adapterCode() . '-msg',
            transportTopic: $topic,
            transportEndpoint: $endpoint,
        );
    }

    protected function rejected(string $errorCode, string $errorMessage): ProtocolDispatchResult
    {
        return new ProtocolDispatchResult(
            acceptedByTransport: false,
            transportStatus: 'rejected',
            errorCode: $errorCode,
            errorMessage: $errorMessage,
        );
    }
}
