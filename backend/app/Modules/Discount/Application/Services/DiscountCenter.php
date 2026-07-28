<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\Services;

use App\Modules\Discount\Domain\DTO\DiscountApplyResultDTO;
use App\Modules\Discount\Domain\DTO\DiscountPlanDTO;
use App\Modules\Discount\Domain\DTO\DiscountReservationDTO;
use App\Modules\Discount\Domain\DTO\DiscountRollbackResultDTO;

class DiscountCenter
{
    public function __construct(
        private readonly DiscountEligibilityService $discountEligibilityService,
        private readonly DiscountReservationService $discountReservationService,
        private readonly DiscountApplyService $discountApplyService,
        private readonly DiscountRollbackService $discountRollbackService,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     * @return array{eligible:list<array<string, mixed>>,rejected:list<array<string, mixed>>}
     */
    public function checkEligibility(array $assets, array $context = []): array
    {
        return $this->discountEligibilityService->check($assets, $context);
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function reserve(string $reservationNo, string $businessNo, array $assets, array $context = []): DiscountReservationDTO
    {
        return $this->discountReservationService->reserve($reservationNo, $businessNo, $assets, $context);
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function release(string $businessNo, array $assets, array $context = []): DiscountRollbackResultDTO
    {
        return $this->discountRollbackService->release($businessNo, $assets, $context);
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function apply(string $businessNo, DiscountPlanDTO $plan, array $assets, array $context = []): DiscountApplyResultDTO
    {
        return $this->discountApplyService->apply($businessNo, $plan, $assets, $context);
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function rollback(string $businessNo, array $assets, array $context = []): DiscountRollbackResultDTO
    {
        return $this->discountRollbackService->rollback($businessNo, $assets, $context);
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function selectOptimalPlan(array $assets, array $context = []): DiscountPlanDTO
    {
        $eligibility = $this->discountEligibilityService->check($assets, $context);
        $eligible = $eligibility['eligible'];
        $conflict = $this->hasStackConflict($eligible);

        usort($eligible, function (array $left, array $right): int {
            $priority = $this->assetPriority((string) ($left['asset_type'] ?? ''))
                <=> $this->assetPriority((string) ($right['asset_type'] ?? ''));
            if ($priority !== 0) {
                return $priority;
            }

            return (float) ($right['deduct_amount'] ?? 0) <=> (float) ($left['deduct_amount'] ?? 0);
        });

        $selected = $eligible === [] ? [] : [$eligible[0]];
        $selectedType = (string) ($selected[0]['asset_type'] ?? '');

        return new DiscountPlanDTO(
            planCode: $selected === [] ? 'none' : 'best-' . $selectedType,
            stackRuleCode: $conflict ? 'conflict_detected' : 'default',
            selectedAssets: $selected,
            breakdown: $selected,
            freeDurationDeductAmount: $selectedType === 'card' ? $this->moneyFromFreeDuration($selected[0]) : '0.00',
            couponDeductAmount: $selectedType === 'coupon' ? (string) ($selected[0]['deduct_amount'] ?? '0.00') : '0.00',
            giftBalancePaidAmount: $selectedType === 'gift_balance' ? (string) ($selected[0]['deduct_amount'] ?? '0.00') : '0.00',
            principalBalancePaidAmount: $selectedType === 'principal_balance' ? (string) ($selected[0]['deduct_amount'] ?? '0.00') : '0.00',
            thirdPartyVoucherDeductAmount: $selectedType === 'third_party_voucher' ? (string) ($selected[0]['deduct_amount'] ?? '0.00') : '0.00',
            conflicted: $conflict,
            metadata: [
                'eligible_count' => count($eligible),
                'rejected_count' => count($eligibility['rejected']),
            ],
        );
    }

    public function overview(): array
    {
        return [
            'module' => 'Discount',
            'status' => 'ready',
            'message' => 'Discount center skeleton is ready for eligibility, reserve, apply, rollback, and recharge reward orchestration.',
        ];
    }

    /**
     * @param list<array<string, mixed>> $eligibleAssets
     */
    private function hasStackConflict(array $eligibleAssets): bool
    {
        $types = array_values(array_unique(array_map(
            static fn (array $asset): string => (string) ($asset['asset_type'] ?? ''),
            $eligibleAssets
        )));

        return in_array('coupon', $types, true)
            && (in_array('third_party_voucher', $types, true) || in_array('card', $types, true));
    }

    private function assetPriority(string $assetType): int
    {
        return match ($assetType) {
            'card' => 1,
            'gift_balance' => 2,
            'coupon' => 3,
            'principal_balance' => 4,
            'third_party_voucher' => 5,
            default => 99,
        };
    }

    /**
     * @param array<string, mixed> $asset
     */
    private function moneyFromFreeDuration(array $asset): string
    {
        $seconds = (int) ($asset['free_duration_seconds'] ?? 0);

        return number_format($seconds / 60, 2, '.', '');
    }
}
