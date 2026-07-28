<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Objects;

use DateTimeImmutable;

final readonly class BillingContext
{
    /**
     * @param array<string, mixed> $metadata
     * @param list<array<string, mixed>> $selectedDiscountAssets
     */
    public function __construct(
        public string $scenario,
        public DateTimeImmutable $startAt,
        public DateTimeImmutable $endAt,
        public ?int $storeId = null,
        public ?int $categoryId = null,
        public ?int $roomId = null,
        public string $businessType = 'general',
        public ?int $selectedPackageId = null,
        public int $freeDurationSeconds = 0,
        public bool $waivedByMemberCard = false,
        public bool $adminStart = false,
        public int $minimumBillingUnitSeconds = 1,
        public string $roundingMode = 'half_up',
        public string $displayUnit = 'minute',
        public ?string $requestedRefundAmount = null,
        public string $paidAmount = '0.00',
        public string $alreadyRefundedAmount = '0.00',
        public string $currency = 'CNY',
        public array $selectedDiscountAssets = [],
        public array $discountBreakdown = [],
        public array $metadata = [],
    ) {
    }

    public function durationSeconds(): int
    {
        return max(0, $this->endAt->getTimestamp() - $this->startAt->getTimestamp());
    }
}
