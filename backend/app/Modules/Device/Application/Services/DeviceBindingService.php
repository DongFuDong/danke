<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceBinding;

class DeviceBindingService
{
    public function __construct(
        private readonly DeviceBindingRepositoryInterface $deviceBindingRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function bindStore(int $deviceId, int $storeId, array $metadata = []): array
    {
        $binding = $this->deviceBindingRepository->save(new DeviceBinding(
            id: null,
            deviceId: $deviceId,
            bindingType: 'store',
            storeId: $storeId,
            metadata: $metadata,
        ));

        return [
            'module' => 'Device',
            'surface' => 'device_binding',
            'binding' => $binding->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bindRoom(int $deviceId, int $storeId, int $roomId, array $metadata = []): array
    {
        $binding = $this->deviceBindingRepository->save(new DeviceBinding(
            id: null,
            deviceId: $deviceId,
            bindingType: 'room',
            storeId: $storeId,
            roomId: $roomId,
            metadata: $metadata,
        ));

        return [
            'module' => 'Device',
            'surface' => 'device_binding',
            'binding' => $binding->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bindPublicArea(
        int $deviceId,
        int $storeId,
        string $publicAreaCode = 'public_area',
        array $metadata = []
    ): array {
        $binding = $this->deviceBindingRepository->save(new DeviceBinding(
            id: null,
            deviceId: $deviceId,
            bindingType: 'public_area',
            storeId: $storeId,
            publicAreaCode: $publicAreaCode,
            metadata: $metadata,
        ));

        return [
            'module' => 'Device',
            'surface' => 'device_binding',
            'binding' => $binding->toArray(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function bindRoomsFromCarportIds(
        int $deviceId,
        int $storeId,
        string $carportIds,
        array $metadata = []
    ): array {
        $bindings = [];

        foreach ($this->splitIds($carportIds) as $roomId) {
            $bindings[] = new DeviceBinding(
                id: null,
                deviceId: $deviceId,
                bindingType: 'room',
                storeId: $storeId,
                roomId: $roomId,
                metadata: $metadata + ['source' => 'carport_ids'],
            );
        }

        return array_map(
            static fn (DeviceBinding $binding): array => $binding->toArray(),
            $this->deviceBindingRepository->replaceForDevice($deviceId, $bindings)
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function bindings(int $deviceId): array
    {
        return array_map(
            static fn (DeviceBinding $binding): array => $binding->toArray(),
            $this->deviceBindingRepository->findByDeviceId($deviceId)
        );
    }

    /**
     * @return list<int>
     */
    private function splitIds(string $value): array
    {
        $parts = preg_split('/\s*,\s*/', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(array_map(
            static fn (string $part): ?int => is_numeric($part) ? (int) $part : null,
            $parts
        ))));
    }
}
