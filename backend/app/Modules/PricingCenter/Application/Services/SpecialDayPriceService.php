<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\SpecialDayPrice;
use DateTimeImmutable;

class SpecialDayPriceService
{
    /**
     * @param list<SpecialDayPrice> $rules
     */
    public function match(
        array $rules,
        DateTimeImmutable $at,
        ?int $storeId = null,
        ?int $categoryId = null,
        ?int $roomId = null,
        string $businessType = 'general',
    ): ?SpecialDayPrice {
        $matched = array_values(array_filter(
            $rules,
            fn (SpecialDayPrice $rule): bool => $this->matches($rule, $at, $storeId, $categoryId, $roomId, $businessType)
        ));

        if ($matched === []) {
            return null;
        }

        usort($matched, function (SpecialDayPrice $left, SpecialDayPrice $right): int {
            $scopeRank = $this->scopeRank($right->scopeType) <=> $this->scopeRank($left->scopeType);
            if ($scopeRank !== 0) {
                return $scopeRank;
            }

            return $right->version <=> $left->version;
        });

        return $matched[0];
    }

    private function matches(
        SpecialDayPrice $rule,
        DateTimeImmutable $at,
        ?int $storeId,
        ?int $categoryId,
        ?int $roomId,
        string $businessType,
    ): bool {
        if (! $rule->enabled) {
            return false;
        }

        if ($rule->businessType !== 'general' && $rule->businessType !== $businessType) {
            return false;
        }

        if ($rule->effectiveFrom !== null && $at < $rule->effectiveFrom) {
            return false;
        }

        if ($rule->effectiveTo !== null && $at > $rule->effectiveTo) {
            return false;
        }

        $scopeMatches = match ($rule->scopeType) {
            'room' => $roomId !== null && $rule->roomId === $roomId,
            'category' => $categoryId !== null && $rule->categoryId === $categoryId,
            'store' => $storeId !== null && $rule->storeId === $storeId,
            default => false,
        };

        if (! $scopeMatches) {
            return false;
        }

        return match ($rule->ruleType) {
            'weekday' => $rule->ruleValue === (string) (int) $at->format('w'),
            'month_day' => in_array((int) $at->format('j'), $this->explodeIntList($rule->ruleValue), true),
            'calendar_date' => $rule->ruleValue === $at->format('Y-m-d'),
            default => false,
        };
    }

    /**
     * @return list<int>
     */
    private function explodeIntList(string $raw): array
    {
        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $item): int => (int) trim($item),
            explode(',', $raw)
        ), static fn (int $value): bool => $value > 0));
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
