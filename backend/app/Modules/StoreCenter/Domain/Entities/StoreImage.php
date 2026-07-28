<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Entities;

use App\Modules\StoreCenter\Domain\Enums\StoreImageType;

final readonly class StoreImage
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public StoreImageType $imageType,
        public string $imageUrl,
        public ?int $legacyStorePicId = null,
        public ?string $businessType = null,
        public int $sortOrder = 0,
        public bool $isCover = false,
        public ?array $meta = null,
    ) {
    }
}
