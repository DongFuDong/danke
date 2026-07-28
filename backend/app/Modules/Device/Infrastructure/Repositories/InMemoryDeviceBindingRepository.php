<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceBinding;
use DateTimeImmutable;

class InMemoryDeviceBindingRepository implements DeviceBindingRepositoryInterface
{
    /**
     * @var array<int, DeviceBinding>
     */
    private array $bindings = [];

    private int $nextId = 1;

    public function save(DeviceBinding $binding): DeviceBinding
    {
        $persisted = new DeviceBinding(
            id: $binding->id ?? $this->nextId++,
            deviceId: $binding->deviceId,
            bindingType: $binding->bindingType,
            storeId: $binding->storeId,
            roomId: $binding->roomId,
            publicAreaCode: $binding->publicAreaCode,
            metadata: $binding->metadata,
            activeFlag: $binding->activeFlag,
            boundAt: $binding->boundAt ?? new DateTimeImmutable(),
            unboundAt: $binding->unboundAt,
        );

        $this->bindings[$persisted->id ?? 0] = $persisted;

        return $persisted;
    }

    public function replaceForDevice(int $deviceId, array $bindings): array
    {
        $this->bindings = array_filter(
            $this->bindings,
            static fn (DeviceBinding $binding): bool => $binding->deviceId !== $deviceId
        );

        $persisted = [];
        foreach ($bindings as $binding) {
            $persisted[] = $this->save($binding);
        }

        return $persisted;
    }

    public function findByDeviceId(int $deviceId): array
    {
        return array_values(array_filter(
            $this->bindings,
            static fn (DeviceBinding $binding): bool => $binding->deviceId === $deviceId
        ));
    }

    public function all(): array
    {
        return array_values($this->bindings);
    }

    public function findActiveRoomBindingByDeviceId(int $deviceId): ?DeviceBinding
    {
        $bindings = array_values(array_filter(
            $this->bindings,
            static fn (DeviceBinding $binding): bool => $binding->deviceId === $deviceId
                && $binding->bindingType === 'room'
                && $binding->activeFlag
                && $binding->unboundAt === null
        ));

        usort($bindings, static fn (DeviceBinding $left, DeviceBinding $right): int => ($right->id ?? 0) <=> ($left->id ?? 0));

        return $bindings[0] ?? null;
    }

    public function findActiveRoomBindingByRoomId(int $roomId): ?DeviceBinding
    {
        $bindings = array_values(array_filter(
            $this->bindings,
            static fn (DeviceBinding $binding): bool => $binding->roomId === $roomId
                && $binding->bindingType === 'room'
                && $binding->activeFlag
                && $binding->unboundAt === null
        ));

        usort($bindings, static fn (DeviceBinding $left, DeviceBinding $right): int => ($right->id ?? 0) <=> ($left->id ?? 0));

        return $bindings[0] ?? null;
    }

    public function deactivateActiveRoomBindings(int $deviceId): void
    {
        foreach ($this->bindings as $key => $binding) {
            if ($binding->deviceId !== $deviceId || $binding->bindingType !== 'room' || ! $binding->activeFlag || $binding->unboundAt !== null) {
                continue;
            }

            $this->bindings[$key] = new DeviceBinding(
                id: $binding->id,
                deviceId: $binding->deviceId,
                bindingType: $binding->bindingType,
                storeId: $binding->storeId,
                roomId: $binding->roomId,
                publicAreaCode: $binding->publicAreaCode,
                metadata: $binding->metadata,
                activeFlag: false,
                boundAt: $binding->boundAt,
                unboundAt: new DateTimeImmutable(),
            );
        }
    }

    public function findActiveRoomBindingsByDeviceIds(array $deviceIds): array
    {
        $bindings = [];

        foreach ($deviceIds as $deviceId) {
            $binding = $this->findActiveRoomBindingByDeviceId($deviceId);
            if ($binding !== null) {
                $bindings[$deviceId] = $binding;
            }
        }

        return $bindings;
    }
}
