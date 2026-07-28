<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Entities;

final readonly class OrderAmountSnapshot
{
    public function __construct(
        public string $snapshotType = 'main_order',
        public ?int $sourceBillingSnapshotId = null,
        public string $originalAmount = '0.00',
        public string $listPriceAmount = '0.00',
        public string $discountAmount = '0.00',
        public string $couponAmount = '0.00',
        public string $benefitWriteoffAmount = '0.00',
        public string $freeDurationDeductAmount = '0.00',
        public string $couponDeductAmount = '0.00',
        public string $giftBalancePaidAmount = '0.00',
        public string $principalBalancePaidAmount = '0.00',
        public string $principalBalanceRefundedAmount = '0.00',
        public string $giftBalanceRefundedAmount = '0.00',
        public string $settlementBaseAmount = '0.00',
        public string $walletPrincipalAmount = '0.00',
        public string $walletGiftAmount = '0.00',
        public string $channelPaidAmount = '0.00',
        public string $payableAmount = '0.00',
        public string $paidAmount = '0.00',
        public string $refundAmount = '0.00',
        public string $finalAmount = '0.00',
        public string $summaryAmount = '0.00',
        public ?string $currency = 'CNY',
        public ?array $breakdown = null,
    ) {
    }
}
