<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceAlertRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceAlert;

class InMemoryDeviceAlertRepository implements DeviceAlertRepositoryInterface
{
    /**
     * @var array<int, DeviceAlert>
     */
    private array $alerts = [];

    private int $nextId = 1;

    public function append(DeviceAlert $alert): DeviceAlert
    {
        $persisted = new DeviceAlert(
            id: $alert->id ?? $this->nextId++,
            alertType: $alert->alertType,
            alertLevel: $alert->alertLevel,
            deviceId: $alert->deviceId,
            commandNo: $alert->commandNo,
            receiptNo: $alert->receiptNo,
            message: $alert->message,
            context: $alert->context,
            escalated: $alert->escalated,
            occurredAt: $alert->occurredAt,
        );

        $this->alerts[$persisted->id ?? 0] = $persisted;

        return $persisted;
    }

    public function all(): array
    {
        return array_values($this->alerts);
    }
}
