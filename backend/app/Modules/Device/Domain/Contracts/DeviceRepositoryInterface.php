<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\Device;

interface DeviceRepositoryInterface
{
    public function upsert(Device $device): Device;

    public function findById(int $id): ?Device;

    public function findByDeviceNo(string $deviceNo): ?Device;

    /**
     * @return list<Device>
     */
    public function all(): array;

    /**
     * @param array<string, mixed> $filters
     * @return list<Device>
     */
    public function search(array $filters = []): array;

    public function updateOnlineStatus(int $deviceId, \App\Modules\Device\Domain\Enums\OnlineStatus $onlineStatus): void;
}
