<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Listeners;

use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use App\Modules\Device\Domain\Events\DeviceAckReceived;
use App\Modules\Device\Domain\Events\DeviceCommandTimeout;
use App\Modules\Device\Domain\Events\DeviceOffline;
use App\Modules\Device\Domain\Events\DeviceOnline;
use Illuminate\Events\Dispatcher;

class DeviceOpsLogSubscriber
{
    public function __construct(
        private readonly DeviceOpsLogProjector $deviceOpsLogProjector,
    ) {
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(DeviceAckReceived::class, [$this, 'onAckReceived']);
        $events->listen(DeviceOnline::class, [$this, 'onDeviceOnline']);
        $events->listen(DeviceOffline::class, [$this, 'onDeviceOffline']);
        $events->listen(DeviceCommandTimeout::class, [$this, 'onCommandTimeout']);
    }

    public function onAckReceived(DeviceAckReceived $event): void
    {
        $this->deviceOpsLogProjector->projectAckReceived(
            $event->deviceId,
            $event->commandNo,
            $event->receiptNo,
        );
    }

    public function onDeviceOnline(DeviceOnline $event): void
    {
        $this->deviceOpsLogProjector->projectConnectivity(
            $event->deviceId,
            'device.online',
            'Device connectivity recovered.',
            $event->sourceType,
        );
    }

    public function onDeviceOffline(DeviceOffline $event): void
    {
        $this->deviceOpsLogProjector->projectConnectivity(
            $event->deviceId,
            'device.offline',
            'Device connectivity degraded to offline.',
            $event->sourceType,
        );
    }

    public function onCommandTimeout(DeviceCommandTimeout $event): void
    {
        $this->deviceOpsLogProjector->projectTimeout(
            $event->deviceId,
            $event->commandNo,
        );
    }
}
