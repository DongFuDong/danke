<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Application\Transformers;

use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;

class MerchantOrderAmountViewTransformer
{
    /**
     * @return array<string, mixed>
     */
    public function transform(OrderAmountSnapshot $snapshot): array
    {
        return [
            'currency' => $snapshot->currency ?? 'CNY',
            'snapshot_type' => $snapshot->snapshotType,
            'summary_amount' => (string) $snapshot->summaryAmount,
            'paid_amount' => (string) $snapshot->paidAmount,
            'refund_amount' => (string) $snapshot->refundAmount,
            'display_lines' => [
                'original_amount' => (string) $snapshot->originalAmount,
                'discount_amount' => (string) $snapshot->discountAmount,
                'coupon_amount' => (string) $snapshot->couponAmount,
                'benefit_writeoff_amount' => (string) $snapshot->benefitWriteoffAmount,
                'free_duration_deduct_amount' => (string) $snapshot->freeDurationDeductAmount,
                'coupon_deduct_amount' => (string) $snapshot->couponDeductAmount,
                'gift_balance_paid_amount' => (string) $snapshot->giftBalancePaidAmount,
                'principal_balance_paid_amount' => (string) $snapshot->principalBalancePaidAmount,
                'wallet_amount' => number_format(
                    ((float) $snapshot->walletPrincipalAmount) + ((float) $snapshot->walletGiftAmount),
                    2,
                    '.',
                    ''
                ),
                'channel_paid_amount' => (string) $snapshot->channelPaidAmount,
            ],
            'surface' => 'merchant_order_amount',
        ];
    }
}
