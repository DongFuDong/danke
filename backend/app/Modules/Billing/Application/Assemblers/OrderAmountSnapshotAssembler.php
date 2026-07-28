<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Assemblers;

use App\Modules\Billing\Application\Factories\AmountSnapshotFactory;
use App\Modules\Billing\Domain\Objects\BillingBreakdownItem;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\BillingSnapshot;
use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;

class OrderAmountSnapshotAssembler
{
    public function __construct(
        private readonly AmountSnapshotFactory $amountSnapshotFactory,
    ) {
    }

    public function assemble(BillingSnapshot $snapshot): OrderAmountSnapshot
    {
        $payload = [
            'original_amount' => $snapshot->billingResult->originalAmount,
            'payable_amount' => $snapshot->billingResult->payableAmount,
            'paid_amount' => (string) ($snapshot->metadata['paid_amount'] ?? $snapshot->billingResult->finalAmount),
            'refund_amount' => $snapshot->billingResult->refundPreviewAmount,
            'final_amount' => $snapshot->billingResult->finalAmount,
            'summary_amount' => (string) ($snapshot->metadata['summary_amount'] ?? $snapshot->billingResult->finalAmount),
            'currency' => $snapshot->billingResult->currency,
            'free_duration_deduct_amount' => (string) ($snapshot->metadata['free_duration_deduct_amount']
                ?? $snapshot->billingResult->metadata['free_duration_deduct_amount']
                ?? '0.00'),
            'coupon_deduct_amount' => (string) ($snapshot->metadata['coupon_deduct_amount']
                ?? $snapshot->billingResult->metadata['coupon_deduct_amount']
                ?? '0.00'),
            'gift_balance_paid_amount' => (string) ($snapshot->metadata['gift_balance_paid_amount']
                ?? $snapshot->billingResult->metadata['gift_balance_paid_amount']
                ?? '0.00'),
            'principal_balance_paid_amount' => (string) ($snapshot->metadata['principal_balance_paid_amount']
                ?? $snapshot->billingResult->metadata['principal_balance_paid_amount']
                ?? '0.00'),
            'breakdown' => array_map(
                static fn (BillingBreakdownItem $item): array => $item->toArray(),
                $snapshot->billingResult->breakdownItems
            ),
        ] + $snapshot->metadata;

        return match ($snapshot->snapshotType) {
            'renewal_order' => $this->amountSnapshotFactory->makeRenewalSnapshot($payload),
            'summary_amount' => $this->amountSnapshotFactory->makeSummarySnapshot($payload),
            default => $this->amountSnapshotFactory->makeMainOrderSnapshot($payload),
        };
    }

    public function fromResult(BillingResult $result, string $snapshotType = 'main_order', array $metadata = []): OrderAmountSnapshot
    {
        return $this->assemble(new BillingSnapshot(
            snapshotType: $snapshotType,
            billingResult: $result,
            metadata: $metadata,
        ));
    }
}
