<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceLog;

interface DeviceLogRepositoryInterface
{
    public function append(DeviceLog $log): DeviceLog;

    /**
     * @return list<DeviceLog>
     */
    public function findByDeviceId(int $deviceId): array;

    public function existsByProjectionKey(string $projectionKey): bool;

    /**
     * @param array<string, mixed> $filters
     * @return list<DeviceLog>
     */
    public function query(array $filters = []): array;

    /**
     * @return list<DeviceLog>
     */
    public function all(): array;
}
