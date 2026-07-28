<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class PriceRule
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $ruleNo,
        public string $scopeType,
        public ?int $storeId,
        public ?int $categoryId = null,
        public ?int $roomId = null,
        public string $businessType = 'general',
        public int $version = 1,
        public ?DateTimeImmutable $effectiveFrom = null,
        public ?DateTimeImmutable $effectiveTo = null,
        public bool $enabled = true,
        public int $priority = 0,
        public ?array $meta = null,
        public string $billingStrategy = 'minute',
    ) {
    }
}
