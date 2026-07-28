<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class SpecialDayPrice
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
        public string $ruleType = 'weekday',
        public string $ruleValue = '',
        public ?int $overrideBaseDurationMinutes = null,
        public ?string $overrideBasePrice = null,
        public ?string $overrideOverPrice = null,
        public int $version = 1,
        public ?DateTimeImmutable $effectiveFrom = null,
        public ?DateTimeImmutable $effectiveTo = null,
        public bool $enabled = true,
        public ?int $legacyMemberDayId = null,
        public ?array $meta = null,
    ) {
    }
}
