<?php

declare(strict_types=1);

namespace App\Modules\Store\Application\Services;

class StoreApplicationService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        return [
            'module' => 'Store',
            'status' => 'placeholder',
            'filters' => $filters,
            'message' => 'Store module skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function show(int $storeId): array
    {
        return [
            'module' => 'Store',
            'status' => 'placeholder',
            'store_id' => $storeId,
            'message' => 'Store detail skeleton is ready.',
        ];
    }
}
