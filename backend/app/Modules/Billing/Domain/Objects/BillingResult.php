<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Objects;

final readonly class BillingResult
{
    /**
     * @param list<BillingBreakdownItem> $breakdownItems
     * @param list<array<string, mixed>> $selectedDiscountAssets
     * @param list<array<string, mixed>> $discountBreakdown
     * @param array<string, mixed> $deposit
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $scenario,
        public string $originalAmount,
        public string $payableAmount,
        public string $finalAmount,
        public string $refundPreviewAmount = '0.00',
        public int $displayDurationMinutes = 0,
        public int $billedDurationSeconds = 0,
        public int $freeDurationSeconds = 0,
        public ?string $matchedRuleScope = null,
        public ?string $matchedRuleNo = null,
        public ?int $selectedPackageId = null,
        public array $selectedDiscountAssets = [],
        public array $discountBreakdown = [],
        public array $breakdownItems = [],
        public array $deposit = [],
        public string $currency = 'CNY',
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scenario' => $this->scenario,
            'original_amount' => $this->originalAmount,
            'payable_amount' => $this->payableAmount,
            'final_amount' => $this->finalAmount,
            'refund_preview_amount' => $this->refundPreviewAmount,
            'display_duration_minutes' => $this->displayDurationMinutes,
            'billed_duration_seconds' => $this->billedDurationSeconds,
            'free_duration_seconds' => $this->freeDurationSeconds,
            'matched_rule_scope' => $this->matchedRuleScope,
            'matched_rule_no' => $this->matchedRuleNo,
            'selected_package_id' => $this->selectedPackageId,
            'selected_discount_assets' => $this->selectedDiscountAssets,
            'discount_breakdown' => $this->discountBreakdown,
            'breakdown' => array_map(
                static fn (BillingBreakdownItem $item): array => $item->toArray(),
                $this->breakdownItems
            ),
            'deposit' => $this->deposit,
            'currency' => $this->currency,
            'metadata' => $this->metadata,
        ];
    }
}
