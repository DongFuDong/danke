<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Entities;

final readonly class StoreBusinessHour
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public string $businessType,
        public ?int $weekday = null,
        public bool $enabled = true,
        public ?string $startTime = null,
        public ?string $endTime = null,
        public bool $crossDay = false,
        public ?array $meta = null,
    ) {
    }
}
