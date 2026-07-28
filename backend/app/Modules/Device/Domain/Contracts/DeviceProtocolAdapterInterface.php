<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope;
use App\Modules\Device\Domain\DTO\ProtocolDispatchResult;

interface DeviceProtocolAdapterInterface
{
    public function adapterCode(): string;

    public function supports(DeviceCommandContext $context): bool;

    public function buildEnvelope(DeviceCommandContext $context): ProtocolDispatchEnvelope;

    public function dispatch(ProtocolDispatchEnvelope $envelope): ProtocolDispatchResult;
}
