<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Contracts;

use App\Modules\RoomCenter\Domain\Entities\RoomCategory;

interface RoomCategoryRepository
{
    public function findById(int $categoryId): ?RoomCategory;

    /**
     * @return list<RoomCategory>
     */
    public function listByStoreId(int $storeId): array;

    public function save(RoomCategory $category): RoomCategory;
}
