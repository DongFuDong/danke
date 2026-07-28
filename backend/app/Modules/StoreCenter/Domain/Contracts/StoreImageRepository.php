<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Contracts;

use App\Modules\StoreCenter\Domain\Entities\StoreImage;

interface StoreImageRepository
{
    /**
     * @return list<StoreImage>
     */
    public function listByStoreId(int $storeId): array;

    /**
     * @param list<StoreImage> $images
     */
    public function saveBatch(array $images): void;
}
