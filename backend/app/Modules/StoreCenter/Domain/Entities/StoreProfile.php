<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Entities;

final readonly class StoreProfile
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public ?string $displayName = null,
        public ?string $shortName = null,
        public ?string $servicePhone = null,
        public ?string $province = null,
        public ?string $city = null,
        public ?string $district = null,
        public ?string $addressLine = null,
        public ?string $description = null,
        public ?string $notice = null,
        public ?array $meta = null,
    ) {
    }
}
