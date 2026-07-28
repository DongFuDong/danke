<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Contracts;

use App\Modules\StoreCenter\Domain\Entities\Store;

interface StoreRepository
{
    public function findById(int $storeId): ?Store;

    public function findByLegacyStoreId(int $legacyStoreId): ?Store;

    /**
     * @param array<string, mixed> $filters
     * @return list<Store>
     */
    public function search(array $filters = []): array;

    public function save(Store $store): Store;
}
