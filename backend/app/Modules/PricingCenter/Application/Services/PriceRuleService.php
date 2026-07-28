<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use DateTimeImmutable;

class PriceRuleService
{
    /**
     * @return list<string>
     */
    public function supportedScopes(): array
    {
        return ['store', 'category', 'room'];
    }

    /**
     * @param list<PriceRule> $rules
     */
    public function pickApplicableRule(
        array $rules,
        DateTimeImmutable $at,
        ?int $storeId = null,
        ?int $categoryId = null,
        ?int $roomId = null,
        string $businessType = 'general',
    ): ?PriceRule {
        $matched = array_values(array_filter(
            $rules,
            fn (PriceRule $rule): bool => $this->matchesScope($rule, $storeId, $categoryId, $roomId, $businessType)
                && $this->isActiveAt($rule, $at)
        ));

        if ($matched === []) {
            return null;
        }

        usort($matched, function (PriceRule $left, PriceRule $right): int {
            $scopeRank = $this->scopeRank($right->scopeType) <=> $this->scopeRank($left->scopeType);
            if ($scopeRank !== 0) {
                return $scopeRank;
            }

            $versionRank = $right->version <=> $left->version;
            if ($versionRank !== 0) {
                return $versionRank;
            }

            return ($right->priority <=> $left->priority);
        });

        return $matched[0];
    }

    public function matchesScope(
        PriceRule $rule,
        ?int $storeId,
        ?int $categoryId,
        ?int $roomId,
        string $businessType = 'general',
    ): bool {
        if (! $rule->enabled) {
            return false;
        }

        if ($rule->businessType !== 'general' && $rule->businessType !== $businessType) {
            return false;
        }

        return match ($rule->scopeType) {
            'room' => $roomId !== null && $rule->roomId === $roomId,
            'category' => $categoryId !== null
                && $rule->categoryId === $categoryId
                && ($storeId === null || $rule->storeId === $storeId),
            'store' => $storeId !== null && $rule->storeId === $storeId,
            default => false,
        };
    }

    public function isActiveAt(PriceRule $rule, DateTimeImmutable $at): bool
    {
        if ($rule->effectiveFrom !== null && $at < $rule->effectiveFrom) {
            return false;
        }

        if ($rule->effectiveTo !== null && $at > $rule->effectiveTo) {
            return false;
        }

        return true;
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
