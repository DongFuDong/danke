<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Contracts;

use App\Modules\Device\Domain\DTO\DeviceCommandAcceptResult;
use App\Modules\Device\Domain\DTO\DeviceCommandRequest;

interface SceneDeviceCommandBusInterface
{
    public function dispatch(DeviceCommandRequest $request): DeviceCommandAcceptResult;
}
