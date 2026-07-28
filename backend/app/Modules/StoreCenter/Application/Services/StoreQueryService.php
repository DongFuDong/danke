<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Application\Services;

class StoreQueryService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function normalizeFilters(array $filters): array
    {
        return [
            'page' => $this->positiveInt($filters['page'] ?? 1, 1),
            'page_size' => min(100, $this->positiveInt($filters['page_size'] ?? 20, 20)),
            'franchisee_id' => isset($filters['franchisee_id']) ? (int) $filters['franchisee_id'] : null,
            'city' => isset($filters['city']) ? trim((string) $filters['city']) : null,
            'status' => isset($filters['status']) ? (string) $filters['status'] : null,
            'open_status' => isset($filters['open_status']) ? (string) $filters['open_status'] : null,
            'device_online_status' => isset($filters['device_online_status']) ? (string) $filters['device_online_status'] : null,
            'business_type' => isset($filters['business_type']) ? (string) $filters['business_type'] : null,
            'keyword' => isset($filters['keyword']) ? trim((string) $filters['keyword']) : null,
        ];
    }

    private function positiveInt(mixed $value, int $fallback): int
    {
        $intValue = (int) $value;

        return $intValue > 0 ? $intValue : $fallback;
    }
}
