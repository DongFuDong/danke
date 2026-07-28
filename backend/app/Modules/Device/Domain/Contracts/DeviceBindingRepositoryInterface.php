<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceBinding;

interface DeviceBindingRepositoryInterface
{
    public function save(DeviceBinding $binding): DeviceBinding;

    /**
     * @param list<DeviceBinding> $bindings
     * @return list<DeviceBinding>
     */
    public function replaceForDevice(int $deviceId, array $bindings): array;

    /**
     * @return list<DeviceBinding>
     */
    public function findByDeviceId(int $deviceId): array;

    /**
     * @return list<DeviceBinding>
     */
    public function all(): array;

    public function findActiveRoomBindingByDeviceId(int $deviceId): ?DeviceBinding;

    public function findActiveRoomBindingByRoomId(int $roomId): ?DeviceBinding;

    public function deactivateActiveRoomBindings(int $deviceId): void;

    /**
     * @param list<int> $deviceIds
     * @return array<int, DeviceBinding>
     */
    public function findActiveRoomBindingsByDeviceIds(array $deviceIds): array;
}
