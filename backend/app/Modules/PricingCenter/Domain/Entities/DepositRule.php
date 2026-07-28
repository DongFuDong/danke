<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class DepositRule
{
    /**
     * @param list<int> $waiverDurationMinutes
     * @param list<int> $waiverPackageIds
     * @param list<int> $waiverMemberCardIds
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $scopeType,
        public ?int $storeId,
        public ?int $categoryId = null,
        public ?int $roomId = null,
        public ?int $priceRuleId = null,
        public string $depositAmount = '0.00',
        public string $depositMode = 'required',
        public array $waiverDurationMinutes = [],
        public array $waiverPackageIds = [],
        public array $waiverMemberCardIds = [],
        public int $version = 1,
        public ?DateTimeImmutable $effectiveFrom = null,
        public ?DateTimeImmutable $effectiveTo = null,
        public bool $enabled = true,
        public ?array $meta = null,
    ) {
    }
}
