<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\DepositRule;
use DateTimeImmutable;

class DepositRuleService
{
    /**
     * @param list<DepositRule> $depositRules
     * @param list<int> $selectedPackageIds
     * @return array{deposit_amount:string, deposit_mode:string, matched_waiver_duration_minutes:?int}
     */
    public function resolve(
        array $depositRules,
        int $plannedDurationMinutes,
        DateTimeImmutable $at,
        ?int $storeId = null,
        ?int $categoryId = null,
        ?int $roomId = null,
        string $businessType = 'general',
        array $selectedPackageIds = [],
        bool $waivedByMemberCard = false,
    ): array {
        $rule = $this->pickApplicableRule(
            $depositRules,
            $at,
            $storeId,
            $categoryId,
            $roomId,
            $businessType
        );

        if ($rule === null) {
            return [
                'deposit_amount' => '0.00',
                'deposit_mode' => 'not_configured',
                'matched_waiver_duration_minutes' => null,
            ];
        }

        if ($waivedByMemberCard && $rule->waiverMemberCardIds !== []) {
            return [
                'deposit_amount' => '0.00',
                'deposit_mode' => 'waived_by_member_card',
                'matched_waiver_duration_minutes' => null,
            ];
        }

        if ($selectedPackageIds !== [] && array_intersect($selectedPackageIds, $rule->waiverPackageIds) !== []) {
            return [
                'deposit_amount' => '0.00',
                'deposit_mode' => 'waived_by_package',
                'matched_waiver_duration_minutes' => null,
            ];
        }

        foreach ($rule->waiverDurationMinutes as $durationMinutes) {
            if ($plannedDurationMinutes >= $durationMinutes) {
                return [
                    'deposit_amount' => '0.00',
                    'deposit_mode' => 'waived_by_duration',
                    'matched_waiver_duration_minutes' => $durationMinutes,
                ];
            }
        }

        return [
            'deposit_amount' => $rule->depositAmount,
            'deposit_mode' => $rule->depositMode,
            'matched_waiver_duration_minutes' => null,
        ];
    }

    /**
     * @param list<DepositRule> $depositRules
     */
    public function pickApplicableRule(
        array $depositRules,
        DateTimeImmutable $at,
        ?int $storeId = null,
        ?int $categoryId = null,
        ?int $roomId = null,
        string $businessType = 'general',
    ): ?DepositRule {
        $matched = array_values(array_filter(
            $depositRules,
            function (DepositRule $rule) use ($at, $storeId, $categoryId, $roomId, $businessType): bool {
                if (! $rule->enabled) {
                    return false;
                }

                if ($rule->effectiveFrom !== null && $at < $rule->effectiveFrom) {
                    return false;
                }

                if ($rule->effectiveTo !== null && $at > $rule->effectiveTo) {
                    return false;
                }

                if (($rule->meta['business_type'] ?? $businessType) !== $businessType
                    && ($rule->meta['business_type'] ?? 'general') !== 'general') {
                    return false;
                }

                return match ($rule->scopeType) {
                    'room' => $roomId !== null && $rule->roomId === $roomId,
                    'category' => $categoryId !== null && $rule->categoryId === $categoryId,
                    'store' => $storeId !== null && $rule->storeId === $storeId,
                    default => false,
                };
            }
        ));

        if ($matched === []) {
            return null;
        }

        usort($matched, function (DepositRule $left, DepositRule $right): int {
            $scopeRank = $this->scopeRank($right->scopeType) <=> $this->scopeRank($left->scopeType);
            if ($scopeRank !== 0) {
                return $scopeRank;
            }

            return $right->version <=> $left->version;
        });

        return $matched[0];
    }

    private function scopeRank(string $scopeType): int
    {
        return match ($scopeType) {
            'room' => 3,
            'category' => 2,
            'store' => 1,
            default => 0,
        };
    }
}
