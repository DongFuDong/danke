<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Contracts;

use App\Modules\StoreCenter\Domain\Entities\StoreProfile;

interface StoreProfileRepository
{
    public function findByStoreId(int $storeId): ?StoreProfile;

    public function save(StoreProfile $profile): StoreProfile;
}
