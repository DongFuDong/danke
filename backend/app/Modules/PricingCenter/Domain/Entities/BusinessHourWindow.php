<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Domain\Entities;

final readonly class BusinessHourWindow
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public int $storeId,
        public string $businessType = 'general',
        public ?int $weekday = null,
        public bool $enabled = true,
        public string $startTime = '00:00:00',
        public string $endTime = '00:00:00',
        public bool $crossDay = false,
        public ?array $meta = null,
    ) {
    }
}
