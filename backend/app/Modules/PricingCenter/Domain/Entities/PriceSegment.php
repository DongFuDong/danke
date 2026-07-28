<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Domain\Entities;

final readonly class PriceSegment
{
    /**
     * @param list<int> $waiverDurationMinutes
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public ?int $priceRuleId,
        public string $startTime,
        public string $endTime,
        public int $durationSeconds,
        public string $hourlyPrice,
        public string $pricePerSecondCent,
        public string $depositAmount = '0.00',
        public string $minimumChargeAmount = '0.00',
        public int $minimumChargeDurationSeconds = 0,
        public array $waiverDurationMinutes = [],
        public int $sortOrder = 0,
        public ?int $legacyWashPriceId = null,
        public ?array $meta = null,
        public ?int $weekday = null,
        public bool $enabled = true,
        public string $priceType = 'minute',
        public ?string $packagePrice = null,
        public ?int $packageMinutes = null,
    ) {
    }
}
