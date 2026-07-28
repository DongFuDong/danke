<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Objects\BillingBreakdownItem;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateTimeImmutable;
use RuntimeException;

class BillingEngine
{
    public function __construct(
        private readonly BillingRuleResolver $billingRuleResolver,
        private readonly BillingTimelineBuilder $billingTimelineBuilder,
        private readonly BillingPrecisionPolicy $billingPrecisionPolicy,
    ) {
    }

    public function quote(BillingContext $context, PriceRuleAggregate $aggregate): BillingResult
    {
        if ($context->adminStart) {
            return new BillingResult(
                scenario: $context->scenario,
                originalAmount: '0.00',
                payableAmount: '0.00',
                finalAmount: '0.00',
                displayDurationMinutes: $this->billingPrecisionPolicy->displayMinutes($context->durationSeconds()),
                billedDurationSeconds: 0,
                freeDurationSeconds: $context->durationSeconds(),
                breakdownItems: [
                    new BillingBreakdownItem(
                        code: 'admin_start',
                        label: 'Admin start waiver',
                        amount: '0.00',
                        durationSeconds: $context->durationSeconds(),
                        startAt: $context->startAt,
                        endAt: $context->endAt,
                    ),
                ],
                deposit: [
                    'deposit_amount' => '0.00',
                    'deposit_mode' => 'waived_by_admin',
                    'matched_waiver_duration_minutes' => null,
                ],
                selectedDiscountAssets: $context->selectedDiscountAssets,
                discountBreakdown: $context->discountBreakdown,
                currency: $context->currency,
                metadata: [
                    'status' => 'waived_by_admin_start',
                ],
            );
        }

        $durationSeconds = $context->durationSeconds();
        $freeDurationSeconds = min($durationSeconds, max(0, $context->freeDurationSeconds));
        $billableDurationSeconds = max(0, $durationSeconds - $freeDurationSeconds);
        $billableDurationSeconds = $this->billingPrecisionPolicy->applyMinimumBillingUnit(
            $billableDurationSeconds,
            $context->minimumBillingUnitSeconds,
        );

        $rule = $this->billingRuleResolver->resolveRule($context, $aggregate);
        $package = $this->billingRuleResolver->resolvePackage($context, $aggregate);

        if ($rule === null && $package === null && $billableDurationSeconds > 0) {
            throw new RuntimeException('No applicable billing rule or package found.');
        }

        if ($billableDurationSeconds === 0) {
            return new BillingResult(
                scenario: $context->scenario,
                originalAmount: '0.00',
                payableAmount: '0.00',
                finalAmount: '0.00',
                displayDurationMinutes: $this->billingPrecisionPolicy->displayMinutes($durationSeconds),
                billedDurationSeconds: 0,
                freeDurationSeconds: $freeDurationSeconds,
                matchedRuleScope: $rule?->scopeType,
                matchedRuleNo: $rule?->ruleNo,
                selectedPackageId: $package?->id,
                breakdownItems: [
                    new BillingBreakdownItem(
                        code: 'free_duration',
                        label: 'Free duration waiver',
                        amount: '0.00',
                        durationSeconds: $freeDurationSeconds,
                        startAt: $context->startAt,
                        endAt: $context->endAt,
                    ),
                ],
                deposit: $this->billingRuleResolver->resolveDeposit($context, $aggregate, $package?->id !== null ? [$package->id] : []),
                selectedDiscountAssets: $context->selectedDiscountAssets,
                discountBreakdown: $context->discountBreakdown,
                currency: $context->currency,
                metadata: [
                    'status' => 'fully_waived_by_free_duration',
                ],
            );
        }

        $breakdownItems = [];
        $baseAmount = '0.00';
        $minimumChargeAmount = '0.00';

        if ($package !== null) {
            $baseAmount = $package->salePrice;
            $breakdownItems[] = new BillingBreakdownItem(
                code: 'package_price',
                label: $package->planName !== '' ? $package->planName : 'Package price',
                amount: $package->salePrice,
                durationSeconds: $billableDurationSeconds,
                startAt: $context->startAt,
                endAt: $context->endAt,
                metadata: [
                    'package_price_id' => $package->id,
                    'duration_minutes' => $package->durationMinutes,
                ],
            );
        } else {
            $timeline = $this->billingTimelineBuilder->build($context, $rule, $aggregate->segments);
            $billableTimeline = $this->trimFreeDurationFromTimeline($timeline, $freeDurationSeconds);

            $amounts = [];
            foreach ($billableTimeline as $slice) {
                /** @var PriceSegment $segment */
                $segment = $slice['segment'];
                $sliceAmount = $this->calculateSliceAmount($segment, $slice['duration_seconds']);
                $amounts[] = $sliceAmount;
                $breakdownItems[] = new BillingBreakdownItem(
                    code: 'time_slice',
                    label: sprintf('%s-%s', $segment->startTime, $segment->endTime),
                    amount: $sliceAmount,
                    durationSeconds: $slice['duration_seconds'],
                    startAt: $slice['start_at'],
                    endAt: $slice['end_at'],
                    metadata: [
                        'price_rule_id' => $segment->priceRuleId,
                        'segment_id' => $segment->id,
                        'minimum_charge_amount' => $segment->minimumChargeAmount,
                    ],
                );
                $minimumChargeAmount = $this->resolveMinimumChargeAmount(
                    $minimumChargeAmount,
                    $segment,
                    $billableDurationSeconds,
                );
            }

            $baseAmount = $this->billingPrecisionPolicy->sumMoney($amounts);
        }

        $finalAmount = $baseAmount;
        if ($this->billingPrecisionPolicy->centsFromDecimal($minimumChargeAmount) > $this->billingPrecisionPolicy->centsFromDecimal($finalAmount)) {
            $finalAmount = $minimumChargeAmount;
            $breakdownItems[] = new BillingBreakdownItem(
                code: 'minimum_charge_floor',
                label: 'Minimum charge floor',
                amount: $minimumChargeAmount,
                durationSeconds: $billableDurationSeconds,
            );
        }

        return new BillingResult(
            scenario: $context->scenario,
            originalAmount: $baseAmount,
            payableAmount: $finalAmount,
            finalAmount: $finalAmount,
            displayDurationMinutes: $this->billingPrecisionPolicy->displayMinutes($durationSeconds),
            billedDurationSeconds: $billableDurationSeconds,
            freeDurationSeconds: $freeDurationSeconds,
            matchedRuleScope: $rule?->scopeType,
            matchedRuleNo: $rule?->ruleNo,
            selectedPackageId: $package?->id,
            selectedDiscountAssets: $context->selectedDiscountAssets,
            discountBreakdown: $context->discountBreakdown,
            breakdownItems: $breakdownItems,
            deposit: $this->billingRuleResolver->resolveDeposit($context, $aggregate, $package?->id !== null ? [$package->id] : []),
            currency: $context->currency,
            metadata: [
                'minimum_charge_amount' => $minimumChargeAmount,
                'package_priority_applied' => $package !== null,
            ],
        );
    }

    public function previewRefund(BillingContext $context): BillingResult
    {
        $requestedAmount = $this->billingPrecisionPolicy->normalizeMoney($context->requestedRefundAmount ?? '0.00');
        $paidAmount = $this->billingPrecisionPolicy->normalizeMoney($context->paidAmount);
        $alreadyRefundedAmount = $this->billingPrecisionPolicy->normalizeMoney($context->alreadyRefundedAmount);
        $maxRefundableCents = max(
            0,
            $this->billingPrecisionPolicy->centsFromDecimal($paidAmount)
                - $this->billingPrecisionPolicy->centsFromDecimal($alreadyRefundedAmount)
        );
        $requestedCents = $this->billingPrecisionPolicy->centsFromDecimal($requestedAmount);
        $approvedCents = min($requestedCents, $maxRefundableCents);
        $approvedAmount = $this->billingPrecisionPolicy->decimalFromCents($approvedCents);
        $maxRefundableAmount = $this->billingPrecisionPolicy->decimalFromCents($maxRefundableCents);

        return new BillingResult(
            scenario: $context->scenario,
            originalAmount: $requestedAmount,
            payableAmount: '0.00',
            finalAmount: '0.00',
            refundPreviewAmount: $approvedAmount,
            breakdownItems: [
                new BillingBreakdownItem(
                    code: 'refund_preview',
                    label: 'Refund preview',
                    amount: $approvedAmount,
                    metadata: [
                        'requested_amount' => $requestedAmount,
                        'max_refundable_amount' => $maxRefundableAmount,
                    ],
                ),
            ],
            deposit: [
                'deposit_amount' => '0.00',
                'deposit_mode' => 'not_applicable',
                'matched_waiver_duration_minutes' => null,
            ],
            selectedDiscountAssets: $context->selectedDiscountAssets,
            discountBreakdown: $context->discountBreakdown,
            currency: $context->currency,
            metadata: [
                'requested_amount_cents' => $requestedCents,
                'max_refundable_cents' => $maxRefundableCents,
                'max_refundable_amount' => $maxRefundableAmount,
            ],
        );
    }

    /**
     * @param list<array{segment: PriceSegment, start_at: DateTimeImmutable, end_at: DateTimeImmutable, duration_seconds: int}> $timeline
     * @return list<array{segment: PriceSegment, start_at: DateTimeImmutable, end_at: DateTimeImmutable, duration_seconds: int}>
     */
    private function trimFreeDurationFromTimeline(array $timeline, int $freeDurationSeconds): array
    {
        if ($freeDurationSeconds <= 0) {
            return $timeline;
        }

        $remainingFreeSeconds = $freeDurationSeconds;
        $trimmed = [];

        foreach ($timeline as $slice) {
            if ($remainingFreeSeconds <= 0) {
                $trimmed[] = $slice;
                continue;
            }

            if ($slice['duration_seconds'] <= $remainingFreeSeconds) {
                $remainingFreeSeconds -= $slice['duration_seconds'];
                continue;
            }

            $newStartAt = $slice['start_at']->modify(sprintf('+%d seconds', $remainingFreeSeconds));
            $trimmed[] = [
                'segment' => $slice['segment'],
                'start_at' => $newStartAt,
                'end_at' => $slice['end_at'],
                'duration_seconds' => max(0, $slice['duration_seconds'] - $remainingFreeSeconds),
            ];
            $remainingFreeSeconds = 0;
        }

        return $trimmed;
    }

    private function calculateSliceAmount(PriceSegment $segment, int $durationSeconds): string
    {
        if ($segment->priceType === 'package_block'
            && $segment->packagePrice !== null
            && $segment->packageMinutes !== null
            && $segment->packageMinutes > 0
        ) {
            $packageSeconds = $segment->packageMinutes * 60;
            $blockCount = (int) ceil($durationSeconds / $packageSeconds);

            return $this->billingPrecisionPolicy->sumMoney(
                array_fill(0, $blockCount, $segment->packagePrice)
            );
        }

        $pricePerSecondCent = (float) $segment->pricePerSecondCent;

        if ($pricePerSecondCent <= 0.0) {
            $pricePerSecondCent = (((float) $segment->hourlyPrice) * 100) / 3600;
        }

        $sliceCents = $this->billingPrecisionPolicy->roundCentValue($pricePerSecondCent * $durationSeconds);

        return $this->billingPrecisionPolicy->decimalFromCents($sliceCents);
    }

    private function resolveMinimumChargeAmount(
        string $currentMinimumChargeAmount,
        PriceSegment $segment,
        int $billableDurationSeconds,
    ): string {
        $segmentMinimumChargeAmount = $segment->minimumChargeAmount;

        if ($this->billingPrecisionPolicy->centsFromDecimal($segmentMinimumChargeAmount) <= 0) {
            return $currentMinimumChargeAmount;
        }

        if ($segment->minimumChargeDurationSeconds > 0 && $billableDurationSeconds > $segment->minimumChargeDurationSeconds) {
            return $currentMinimumChargeAmount;
        }

        return $this->billingPrecisionPolicy->centsFromDecimal($segmentMinimumChargeAmount) >
            $this->billingPrecisionPolicy->centsFromDecimal($currentMinimumChargeAmount)
            ? $segmentMinimumChargeAmount
            : $currentMinimumChargeAmount;
    }
}
