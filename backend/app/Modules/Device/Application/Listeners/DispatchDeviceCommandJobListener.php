<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Listeners;

use App\Modules\Device\Application\Services\DeviceCommandService;
use App\Modules\Device\Domain\Events\DeviceCommandRequested;

class DispatchDeviceCommandJobListener
{
    public function __construct(
        private readonly DeviceCommandService $deviceCommandService,
    ) {
    }

    public function handle(DeviceCommandRequested $event): void
    {
        $this->deviceCommandService->requestFromEvent($event);
    }
}
