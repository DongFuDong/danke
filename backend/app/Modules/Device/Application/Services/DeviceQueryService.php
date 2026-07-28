<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

class DeviceQueryService
{
    public function __construct(
        private readonly DeviceCatalogService $deviceCatalogService,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $legacySources
     * @return array<string, mixed>
     */
    public function query(array $filters = [], array $legacySources = []): array
    {
        return $this->deviceCatalogService->query($filters, $legacySources);
    }
}
