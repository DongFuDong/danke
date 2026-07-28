<?php

declare(strict_types=1);

namespace App\Modules\Discount\Domain\DTO;

final readonly class DiscountPlanDTO
{
    /**
     * @param list<array<string, mixed>> $selectedAssets
     * @param list<array<string, mixed>> $breakdown
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $planCode,
        public string $stackRuleCode = 'default',
        public array $selectedAssets = [],
        public array $breakdown = [],
        public string $freeDurationDeductAmount = '0.00',
        public string $couponDeductAmount = '0.00',
        public string $giftBalancePaidAmount = '0.00',
        public string $principalBalancePaidAmount = '0.00',
        public string $thirdPartyVoucherDeductAmount = '0.00',
        public bool $conflicted = false,
        public array $metadata = [],
    ) {
    }
}
