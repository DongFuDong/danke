<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

class DeviceLogQueryService
{
    public function __construct(
        private readonly DeviceLogService $deviceLogService,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function search(array $filters = []): array
    {
        $logs = $this->deviceLogService->query($filters);

        return [
            'items' => $logs,
            'summary' => [
                'total' => count($logs),
                'device_id' => $filters['device_id'] ?? null,
                'store_id' => $filters['store_id'] ?? null,
                'log_type' => $filters['log_type'] ?? null,
            ],
        ];
    }
}
