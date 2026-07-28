<?php

declare(strict_types=1);

namespace App\Modules\Discount\Domain\DTO;

final readonly class DiscountApplyResultDTO
{
    /**
     * @param list<array<string, mixed>> $appliedAssets
     * @param list<array<string, mixed>> $discountBreakdown
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $status,
        public string $businessNo,
        public array $appliedAssets = [],
        public array $discountBreakdown = [],
        public string $freeDurationDeductAmount = '0.00',
        public string $couponDeductAmount = '0.00',
        public string $giftBalancePaidAmount = '0.00',
        public string $principalBalancePaidAmount = '0.00',
        public string $thirdPartyVoucherDeductAmount = '0.00',
        public array $metadata = [],
    ) {
    }
}
