<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Contracts\RefundAmountCalculatorInterface;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationRequestDto;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationResultDto;
use App\Modules\Billing\Domain\DTO\RefundMonetaryBreakdownDTO;

class RefundAmountCalculator implements RefundAmountCalculatorInterface
{
    public function calculate(RefundAmountCalculationRequestDto $request): RefundAmountCalculationResultDto
    {
        $paid = $this->cents($request->paidAmount);
        $refunded = $this->cents($request->alreadyRefundedAmount);
        $requested = $this->cents($request->requestedAmount);
        $maxRefundable = max(0, $paid - $refunded);
        $approved = min($requested, $maxRefundable);
        $scenario = (string) ($request->metadata['refund_scene'] ?? 'after_sale_partial_refund');
        $online = $this->cents((string) ($request->metadata['channel_paid_amount'] ?? $request->paidAmount));
        $principalPaid = $this->cents((string) ($request->metadata['principal_balance_paid_amount'] ?? '0.00'));
        $giftPaid = $this->cents((string) ($request->metadata['gift_balance_paid_amount'] ?? '0.00'));
        $thirdPartyVoucher = $this->cents((string) ($request->metadata['third_party_voucher_amount'] ?? '0.00'));
        $couponReversal = $this->cents((string) ($request->metadata['coupon_deduct_amount'] ?? '0.00'));

        $principalRefund = min($approved, $principalPaid);
        $remainingAfterPrincipal = max(0, $approved - $principalRefund);
        $giftRefund = min($remainingAfterPrincipal, $giftPaid);
        $remainingCash = max(0, $remainingAfterPrincipal - $giftRefund);
        $cashRefund = min($remainingCash, $online);

        if (($request->metadata['contains_coupon_reversal_only'] ?? false) === true) {
            $cashRefund = 0;
        }

        $breakdown = new RefundMonetaryBreakdownDTO(
            orderSnapshot: [
                'paid_amount' => $this->format($paid),
                'already_refunded_amount' => $this->format($refunded),
                'refund_scene' => $scenario,
            ],
            paidComposition: [
                'channel_paid_amount' => $this->format($online),
                'principal_balance_paid_amount' => $this->format($principalPaid),
                'gift_balance_paid_amount' => $this->format($giftPaid),
                'third_party_voucher_amount' => $this->format($thirdPartyVoucher),
            ],
            refundedComposition: [
                'online_refund_amount' => $this->format($cashRefund),
                'principal_balance_refunded_amount' => $this->format($principalRefund),
                'gift_balance_refunded_amount' => $this->format($giftRefund),
                'coupon_reversal_amount' => $this->format($couponReversal),
            ],
            deductionRule: [
                'coupon_reversal_excluded_from_cash_refund' => true,
                'over_refund_blocked' => $requested > $maxRefundable,
            ],
            settlementImpact: [
                'needs_unposted_reduction' => (bool) ($request->metadata['settlement_pending_posting'] ?? false),
                'needs_posted_reversal' => (bool) ($request->metadata['settlement_posted'] ?? false),
            ],
            metadata: [
                'scene' => $scenario,
            ],
        );

        return new RefundAmountCalculationResultDto(
            requestedAmount: $this->format($requested),
            approvedAmount: $this->format($approved),
            maxRefundableAmount: $this->format($maxRefundable),
            exceedsLimit: $requested > $maxRefundable,
            lines: $request->items,
            metadata: [
                'calculator' => self::class,
                'monetary_breakdown' => $breakdown->toArray(),
                'principal_balance_refunded_amount' => $this->format($principalRefund),
                'gift_balance_refunded_amount' => $this->format($giftRefund),
                'channel_refunded_amount' => $this->format($cashRefund),
                'coupon_reversal_amount' => $this->format($couponReversal),
            ],
        );
    }

    private function cents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function format(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
