<?php

declare(strict_types=1);

namespace App\Modules\Store\Domain\Contracts;

use App\Modules\Store\Domain\Entities\Store;

interface StoreRepositoryInterface
{
    public function findById(int $storeId): ?Store;

    public function save(Store $store): Store;
}
