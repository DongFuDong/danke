<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Factories;

use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;
use App\Shared\ValueObjects\Money;

class AmountSnapshotFactory
{
    /**
     * @param array<string, mixed> $payload
     */
    public function makeMainOrderSnapshot(array $payload = []): OrderAmountSnapshot
    {
        return $this->buildSnapshot('main_order', $payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function makeRenewalSnapshot(array $payload = []): OrderAmountSnapshot
    {
        return $this->buildSnapshot('renewal_order', $payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function makeSummarySnapshot(array $payload = []): OrderAmountSnapshot
    {
        return $this->buildSnapshot('summary_amount', $payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildSnapshot(string $snapshotType, array $payload): OrderAmountSnapshot
    {
        $currency = (string) ($payload['currency'] ?? 'CNY');
        $original = Money::fromDecimal((string) ($payload['original_amount'] ?? '0.00'), $currency);
        $discount = Money::fromDecimal((string) ($payload['discount_amount'] ?? '0.00'), $currency);
        $coupon = Money::fromDecimal((string) ($payload['coupon_amount'] ?? '0.00'), $currency);
        $benefitWriteoff = Money::fromDecimal((string) ($payload['benefit_writeoff_amount'] ?? '0.00'), $currency);
        $walletPrincipal = Money::fromDecimal((string) ($payload['wallet_principal_amount'] ?? '0.00'), $currency);
        $walletGift = Money::fromDecimal((string) ($payload['wallet_gift_amount'] ?? '0.00'), $currency);
        $channelPaid = Money::fromDecimal((string) ($payload['channel_paid_amount'] ?? '0.00'), $currency);
        $refund = Money::fromDecimal((string) ($payload['refund_amount'] ?? '0.00'), $currency);
        $freeDurationDeduct = Money::fromDecimal((string) ($payload['free_duration_deduct_amount'] ?? '0.00'), $currency);
        $couponDeduct = Money::fromDecimal((string) ($payload['coupon_deduct_amount'] ?? '0.00'), $currency);
        $giftBalancePaid = Money::fromDecimal((string) ($payload['gift_balance_paid_amount'] ?? '0.00'), $currency);
        $principalBalancePaid = Money::fromDecimal((string) ($payload['principal_balance_paid_amount'] ?? '0.00'), $currency);
        $principalBalanceRefunded = Money::fromDecimal((string) ($payload['principal_balance_refunded_amount'] ?? '0.00'), $currency);
        $giftBalanceRefunded = Money::fromDecimal((string) ($payload['gift_balance_refunded_amount'] ?? '0.00'), $currency);
        $settlementBase = Money::fromDecimal((string) ($payload['settlement_base_amount'] ?? '0.00'), $currency);

        $paid = $walletPrincipal
            ->add($walletGift)
            ->add($channelPaid);

        $final = $original
            ->subtract($discount)
            ->subtract($coupon)
            ->subtract($benefitWriteoff);

        return new OrderAmountSnapshot(
            snapshotType: $snapshotType,
            sourceBillingSnapshotId: isset($payload['source_billing_snapshot_id']) ? (int) $payload['source_billing_snapshot_id'] : null,
            originalAmount: $original->toDecimalString(),
            listPriceAmount: (string) ($payload['list_price_amount'] ?? $original->toDecimalString()),
            discountAmount: $discount->toDecimalString(),
            couponAmount: $coupon->toDecimalString(),
            benefitWriteoffAmount: $benefitWriteoff->toDecimalString(),
            freeDurationDeductAmount: $freeDurationDeduct->toDecimalString(),
            couponDeductAmount: $couponDeduct->toDecimalString(),
            giftBalancePaidAmount: $giftBalancePaid->toDecimalString(),
            principalBalancePaidAmount: $principalBalancePaid->toDecimalString(),
            principalBalanceRefundedAmount: $principalBalanceRefunded->toDecimalString(),
            giftBalanceRefundedAmount: $giftBalanceRefunded->toDecimalString(),
            settlementBaseAmount: $settlementBase->toDecimalString(),
            walletPrincipalAmount: $walletPrincipal->toDecimalString(),
            walletGiftAmount: $walletGift->toDecimalString(),
            channelPaidAmount: $channelPaid->toDecimalString(),
            payableAmount: (string) ($payload['payable_amount'] ?? $final->toDecimalString()),
            paidAmount: (string) ($payload['paid_amount'] ?? $paid->toDecimalString()),
            refundAmount: $refund->toDecimalString(),
            finalAmount: (string) ($payload['final_amount'] ?? $final->toDecimalString()),
            summaryAmount: (string) ($payload['summary_amount'] ?? $final->toDecimalString()),
            currency: $currency,
            breakdown: $payload['breakdown'] ?? null,
        );
    }
}
