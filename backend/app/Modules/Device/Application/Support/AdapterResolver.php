<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Support;

use App\Modules\Device\Application\Exceptions\DeviceCommandException;
use App\Modules\Device\Domain\Contracts\DeviceProtocolAdapterInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandContext;

class AdapterResolver
{
    /**
     * @param iterable<DeviceProtocolAdapterInterface> $adapters
     */
    public function __construct(
        private readonly iterable $adapters,
    ) {
    }

    public function resolve(DeviceCommandContext $context): DeviceProtocolAdapterInterface
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->supports($context)) {
                return $adapter;
            }
        }

        $routeKey = implode('|', array_filter([
            $context->protocolProfileCode,
            $context->protocolType,
            $context->controlPathCode,
            $context->device->deviceTypeCode->value,
        ]));

        throw DeviceCommandException::adapterNotFound($routeKey);
    }
}
