<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\Device\Application\Services\DeviceCommandApplicationService;
use App\Modules\Device\Domain\DTO\DeviceCommandAcceptResult;
use App\Modules\Device\Domain\DTO\DeviceCommandRequest;
use App\Modules\SceneCenter\Domain\Contracts\SceneDeviceCommandBusInterface;

class DeviceCommandSceneGateway implements SceneDeviceCommandBusInterface
{
    public function __construct(
        private readonly DeviceCommandApplicationService $deviceCommandApplicationService,
    ) {
    }

    public function dispatch(DeviceCommandRequest $request): DeviceCommandAcceptResult
    {
        return $this->deviceCommandApplicationService->dispatch($request);
    }
}
