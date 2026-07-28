<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

use App\Modules\Reconciliation\Domain\DTO\FinancialMetricSnapshotDto;

class SnapshotBuilder
{
    /**
     * @param list<array<string, mixed>> $paymentFacts
     * @param list<array<string, mixed>> $thirdPartyCouponFacts
     * @return array<string, mixed>
     */
    public function build(array $paymentFacts, array $thirdPartyCouponFacts = []): array
    {
        $paymentAmount = 0;
        $refundAmount = 0;
        $couponWriteoffAmount = 0;

        foreach ($paymentFacts as $fact) {
            $paymentAmount += $this->toCents($fact['payment_amount'] ?? $fact['amount'] ?? '0.00');
            $refundAmount += $this->toCents($fact['refund_amount'] ?? '0.00');
        }

        foreach ($thirdPartyCouponFacts as $fact) {
            $couponWriteoffAmount += $this->toCents($fact['amount'] ?? '0.00');
        }

        $metrics = [
            new FinancialMetricSnapshotDto(
                metricCode: 'payment_amount',
                metricGroup: 'financial_dashboard',
                metricValue: $this->formatAmount($paymentAmount),
                metricLabel: 'Payment Amount',
            ),
            new FinancialMetricSnapshotDto(
                metricCode: 'refund_amount',
                metricGroup: 'financial_dashboard',
                metricValue: $this->formatAmount($refundAmount),
                metricLabel: 'Refund Amount',
            ),
            new FinancialMetricSnapshotDto(
                metricCode: 'third_party_coupon_writeoff_amount',
                metricGroup: 'financial_dashboard',
                metricValue: $this->formatAmount($couponWriteoffAmount),
                metricLabel: 'Third-party Coupon Writeoff Amount',
            ),
        ];

        return [
            'snapshot_type' => 'financial_dashboard',
            'metrics' => $metrics,
            'payment_amount' => $this->formatAmount($paymentAmount),
            'refund_amount' => $this->formatAmount($refundAmount),
            'third_party_coupon_writeoff_amount' => $this->formatAmount($couponWriteoffAmount),
            'note' => 'Third-party coupon writeoff amount is visible on the dashboard but excluded from payment_amount.',
        ];
    }

    private function toCents(mixed $value): int
    {
        if (is_int($value) || is_float($value)) {
            return (int) round((float) $value * 100);
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) round((float) $value * 100);
        }

        return 0;
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
