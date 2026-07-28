<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceState;

class InMemoryDeviceStateRepository implements DeviceStateRepositoryInterface
{
    /**
     * @var array<int, DeviceState>
     */
    private array $states = [];

    public function upsert(DeviceState $state): DeviceState
    {
        $this->states[$state->deviceId] = $state;

        return $state;
    }

    public function findByDeviceId(int $deviceId): ?DeviceState
    {
        return $this->states[$deviceId] ?? null;
    }

    public function all(): array
    {
        return array_values($this->states);
    }
}
