<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\Services;

use App\Modules\Discount\Domain\AssetAdapters\DiscountAssetAdapter;
use App\Modules\Discount\Domain\DTO\DiscountApplyResultDTO;
use App\Modules\Discount\Domain\DTO\DiscountPlanDTO;

class DiscountApplyService
{
    /**
     * @param list<DiscountAssetAdapter> $assetAdapters
     */
    public function __construct(
        private readonly array $assetAdapters,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function apply(string $businessNo, DiscountPlanDTO $plan, array $assets, array $context = []): DiscountApplyResultDTO
    {
        $applied = [];

        foreach ($assets as $asset) {
            $adapter = $this->adapterFor((string) ($asset['asset_type'] ?? ''));
            $applied[] = ($adapter?->apply($asset, $context) ?? $asset);
        }

        return new DiscountApplyResultDTO(
            status: 'applied',
            businessNo: $businessNo,
            appliedAssets: $applied,
            discountBreakdown: $plan->breakdown,
            freeDurationDeductAmount: $plan->freeDurationDeductAmount,
            couponDeductAmount: $plan->couponDeductAmount,
            giftBalancePaidAmount: $plan->giftBalancePaidAmount,
            principalBalancePaidAmount: $plan->principalBalancePaidAmount,
            thirdPartyVoucherDeductAmount: $plan->thirdPartyVoucherDeductAmount,
            metadata: $context + ['plan_code' => $plan->planCode],
        );
    }

    private function adapterFor(string $assetType): ?DiscountAssetAdapter
    {
        foreach ($this->assetAdapters as $adapter) {
            if ($adapter->assetType() === $assetType) {
                return $adapter;
            }
        }

        return null;
    }
}
