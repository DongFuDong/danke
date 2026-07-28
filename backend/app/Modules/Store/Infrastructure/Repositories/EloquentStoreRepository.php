<?php

declare(strict_types=1);

namespace App\Modules\Store\Infrastructure\Repositories;

use App\Modules\Store\Domain\Contracts\StoreRepositoryInterface;
use App\Modules\Store\Domain\Entities\Store;

class EloquentStoreRepository implements StoreRepositoryInterface
{
    public function findById(int $storeId): ?Store
    {
        return null;
    }

    public function save(Store $store): Store
    {
        return $store;
    }
}
