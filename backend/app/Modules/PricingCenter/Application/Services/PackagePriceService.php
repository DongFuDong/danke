<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\PackagePrice;
use DateTimeImmutable;

class PackagePriceService
{
    /**
     * @param list<PackagePrice> $plans
     * @return list<PackagePrice>
     */
    public function listActivePlans(
        array $plans,
        DateTimeImmutable $at,
        ?int $storeId = null,
        ?int $categoryId = null,
        ?int $roomId = null,
        string $businessType = 'general',
    ): array {
        $matched = array_values(array_filter(
            $plans,
            fn (PackagePrice $plan): bool => $this->matches($plan, $at, $storeId, $categoryId, $roomId, $businessType)
        ));

        usort($matched, fn (PackagePrice $left, PackagePrice $right): int => $left->sortOrder <=> $right->sortOrder);

        return $matched;
    }

    /**
     * @param list<PackagePrice> $plans
     */
    public function findActivePlanById(
        array $plans,
        int $packageId,
        DateTimeImmutable $at,
    ): ?PackagePrice {
        foreach ($plans as $plan) {
            if ($plan->id === $packageId && $this->matches($plan, $at, $plan->storeId, $plan->categoryId, $plan->roomId, $plan->businessType)) {
                return $plan;
            }
        }

        return null;
    }

    private function matches(
        PackagePrice $plan,
        DateTimeImmutable $at,
        ?int $storeId,
        ?int $categoryId,
        ?int $roomId,
        string $businessType,
    ): bool {
        if (! $plan->enabled) {
            return false;
        }

        if ($plan->businessType !== 'general' && $plan->businessType !== $businessType) {
            return false;
        }

        if ($plan->effectiveFrom !== null && $at < $plan->effectiveFrom) {
            return false;
        }

        if ($plan->effectiveTo !== null && $at > $plan->effectiveTo) {
            return false;
        }

        return match ($plan->scopeType) {
            'room' => $roomId !== null && $plan->roomId === $roomId,
            'category' => $categoryId !== null && $plan->categoryId === $categoryId,
            'store' => $storeId !== null && $plan->storeId === $storeId,
            default => false,
        };
    }
}
