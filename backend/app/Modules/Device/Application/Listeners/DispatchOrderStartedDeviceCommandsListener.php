<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Listeners;

use App\Modules\Device\Application\Services\DeviceCommandService;
use App\Modules\Order\Domain\Events\OrderStarted;

class DispatchOrderStartedDeviceCommandsListener
{
    public function __construct(
        private readonly DeviceCommandService $deviceCommandService,
    ) {
    }

    public function handle(OrderStarted $event): void
    {
        $this->deviceCommandService->requestOrderStartDevices($event);
    }
}
