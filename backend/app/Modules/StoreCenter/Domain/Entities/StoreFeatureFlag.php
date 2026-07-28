<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Entities;

final readonly class StoreFeatureFlag
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public string $businessType,
        public string $featureCode,
        public bool $enabled,
        public string $source = 'draft',
        public ?array $meta = null,
    ) {
    }
}
