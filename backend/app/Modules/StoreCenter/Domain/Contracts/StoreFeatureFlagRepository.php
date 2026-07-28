<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Contracts;

use App\Modules\StoreCenter\Domain\Entities\StoreFeatureFlag;

interface StoreFeatureFlagRepository
{
    /**
     * @return list<StoreFeatureFlag>
     */
    public function listByStoreId(int $storeId): array;

    /**
     * @param list<StoreFeatureFlag> $flags
     */
    public function saveBatch(array $flags): void;
}
