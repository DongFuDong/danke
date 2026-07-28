<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceAlert;

interface DeviceAlertRepositoryInterface
{
    public function append(DeviceAlert $alert): DeviceAlert;

    /**
     * @return list<DeviceAlert>
     */
    public function all(): array;
}
