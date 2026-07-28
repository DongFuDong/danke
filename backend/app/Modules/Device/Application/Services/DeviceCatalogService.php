<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Adapters\LegacyDeviceReadAdapter;
use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCapabilityRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceConfigRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceDTO;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceState;
use App\Modules\Device\Domain\Enums\HealthStatus;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\StateConfidence;
use App\Modules\Device\Domain\Enums\SwitchStatus;

class DeviceCatalogService
{
    public function __construct(
        private readonly DeviceRepositoryInterface $deviceRepository,
        private readonly DeviceBindingRepositoryInterface $deviceBindingRepository,
        private readonly DeviceCapabilityRepositoryInterface $deviceCapabilityRepository,
        private readonly DeviceConfigRepositoryInterface $deviceConfigRepository,
        private readonly DeviceStateRepositoryInterface $deviceStateRepository,
        private readonly LegacyDeviceReadAdapter $legacyDeviceReadAdapter,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $legacySources
     * @return array<string, mixed>
     */
    public function query(array $filters = [], array $legacySources = []): array
    {
        $newTruthItems = array_values(array_filter(
            array_map(
                fn (Device $device): DeviceDTO => $this->buildDto($device),
                $this->deviceRepository->all()
            ),
            fn (DeviceDTO $device): bool => $this->matchesFilters($device, $filters)
        ));

        if ($newTruthItems !== []) {
            return [
                'module' => 'Device',
                'surface' => 'device_catalog',
                'source' => 'new_truth',
                'items' => array_map(
                    static fn (DeviceDTO $device): array => $device->toArray(),
                    $newTruthItems
                ),
            ];
        }

        $legacyItems = array_values(array_filter(
            $this->legacyDeviceReadAdapter->read($legacySources),
            fn (DeviceDTO $device): bool => $this->matchesFilters($device, $filters)
        ));

        return [
            'module' => 'Device',
            'surface' => 'device_catalog',
            'source' => $legacyItems === [] ? 'none' : 'legacy_adapter',
            'items' => array_map(
                static fn (DeviceDTO $device): array => $device->toArray(),
                $legacyItems
            ),
        ];
    }

    private function buildDto(Device $device): DeviceDTO
    {
        $bindings = array_map(
            static fn ($binding): array => $binding->toArray(),
            $this->deviceBindingRepository->findByDeviceId($device->id ?? 0)
        );
        $capabilities = array_map(
            static fn ($capability): array => $capability->toArray(),
            $this->deviceCapabilityRepository->findByDeviceId($device->id ?? 0)
        );
        $configs = array_map(
            static fn ($config): array => $config->toArray(),
            $this->deviceConfigRepository->findByDeviceId($device->id ?? 0)
        );
        $state = $this->deviceStateRepository->findByDeviceId($device->id ?? 0);

        return new DeviceDTO(
            id: $device->id,
            deviceNo: $device->deviceNo,
            name: $device->name,
            deviceKind: $device->deviceKind,
            deviceType: $device->deviceType,
            deviceTypeCode: $device->deviceTypeCode,
            status: $device->status,
            gatewayTypeCode: $device->gatewayTypeCode,
            protocolProfileCode: $device->protocolProfileCode,
            onlineStatus: $state?->onlineStatus ?? $device->onlineStatus ?? OnlineStatus::UNKNOWN,
            healthStatus: $state?->healthStatus ?? HealthStatus::UNKNOWN,
            switchStatus: $state?->switchStatus ?? SwitchStatus::UNKNOWN,
            stateConfidence: $state?->stateConfidence ?? StateConfidence::LOW,
            storeId: $device->storeId,
            gatewayId: $device->gatewayId,
            gatewayDeviceId: $device->gatewayDeviceId,
            deviceProtocolId: $device->deviceProtocolId,
            currentRoomId: $this->resolveCurrentRoomId($bindings),
            bindings: $bindings,
            capabilities: $capabilities,
            configs: $configs,
            source: 'new_truth',
            metadata: $device->metadata + [
                'state' => $state instanceof DeviceState ? $state->toArray() : null,
            ],
        );
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function matchesFilters(DeviceDTO $device, array $filters): bool
    {
        if (isset($filters['store_id']) && ! $this->matchesStore($device, (int) $filters['store_id'])) {
            return false;
        }

        if (isset($filters['room_id']) && ! $this->matchesRoom($device, (int) $filters['room_id'])) {
            return false;
        }

        if (isset($filters['device_type_code'])) {
            $codes = is_array($filters['device_type_code'])
                ? $filters['device_type_code']
                : [$filters['device_type_code']];

            if (! in_array($device->deviceTypeCode->value, array_map('strval', $codes), true)) {
                return false;
            }
        }

        if (isset($filters['device_type']) && $device->deviceType->value !== (string) $filters['device_type']) {
            return false;
        }

        if (isset($filters['gateway_id'])) {
            $gatewayId = (int) $filters['gateway_id'];
            if ($device->gatewayId !== $gatewayId && $device->gatewayDeviceId !== $gatewayId) {
                return false;
            }
        }

        if (isset($filters['gateway_type_code']) && $device->gatewayTypeCode->value !== (string) $filters['gateway_type_code']) {
            return false;
        }

        return true;
    }

    private function matchesStore(DeviceDTO $device, int $storeId): bool
    {
        foreach ($device->bindings as $binding) {
            if (($binding['store_id'] ?? null) === $storeId) {
                return true;
            }
        }

        return false;
    }

    private function matchesRoom(DeviceDTO $device, int $roomId): bool
    {
        foreach ($device->bindings as $binding) {
            if (($binding['room_id'] ?? null) === $roomId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array<string, mixed>> $bindings
     */
    private function resolveCurrentRoomId(array $bindings): ?int
    {
        foreach ($bindings as $binding) {
            if (($binding['binding_type'] ?? null) === 'room' && ($binding['active_flag'] ?? true) === true) {
                return isset($binding['room_id']) ? (int) $binding['room_id'] : null;
            }
        }

        return null;
    }
}
