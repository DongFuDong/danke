<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Contracts;

use App\Modules\StoreCenter\Domain\Entities\StoreThirdPartyBinding;

interface StoreThirdPartyBindingRepository
{
    /**
     * @return list<StoreThirdPartyBinding>
     */
    public function listByStoreId(int $storeId): array;

    public function save(StoreThirdPartyBinding $binding): StoreThirdPartyBinding;
}
