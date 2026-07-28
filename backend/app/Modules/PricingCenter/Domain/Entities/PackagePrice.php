<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class PackagePrice
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $scopeType,
        public ?int $storeId,
        public ?int $categoryId = null,
        public ?int $roomId = null,
        public string $businessType = 'general',
        public string $planName = '',
        public int $durationMinutes = 0,
        public string $salePrice = '0.00',
        public bool $enabled = true,
        public int $sortOrder = 0,
        public int $version = 1,
        public ?DateTimeImmutable $effectiveFrom = null,
        public ?DateTimeImmutable $effectiveTo = null,
        public ?int $legacyStorePriceId = null,
        public ?array $meta = null,
    ) {
    }
}
