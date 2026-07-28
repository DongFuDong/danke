<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Projectors\DeviceStateProjector;
use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;

class DeviceStateService
{
    public function __construct(
        private readonly DeviceStateRepositoryInterface $deviceStateRepository,
        private readonly DeviceCatalogService $deviceCatalogService,
        private readonly ?DeviceStateProjector $deviceStateProjector = null,
        private readonly ?DeviceStateSnapshotService $snapshotService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $legacySources
     * @return array<string, mixed>
     */
    public function read(array $filters = [], string $surface = 'shared', array $legacySources = []): array
    {
        $catalog = $this->deviceCatalogService->query($filters, $legacySources);

        return [
            'module' => 'Device',
            'surface' => 'device_state_read',
            'consumer_surface' => $surface,
            'source' => $catalog['source'],
            'items' => array_map(function (array $item): array {
                $snapshot = isset($item['id']) && is_numeric($item['id'])
                    ? $this->snapshotService?->snapshotForDevice((int) $item['id'])
                    : null;

                if ($snapshot === null) {
                    return $item;
                }

                return $item + [
                    'state_snapshot' => $snapshot,
                ];
            }, $catalog['items']),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsert(array $payload): array
    {
        if ($this->deviceStateProjector !== null) {
            $projection = $this->deviceStateProjector->project($payload);

            return [
                'module' => 'Device',
                'surface' => 'device_state_write',
                'status' => 'accepted',
                'state' => $projection['state'],
            ];
        }

        $state = $this->deviceStateRepository->findByDeviceId((int) ($payload['device_id'] ?? 0));

        return [
            'module' => 'Device',
            'surface' => 'device_state_write',
            'status' => 'noop',
            'state' => $state?->toArray(),
        ];
    }
}
