<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\AssetAdapters;

class CouponAssetAdapter extends AbstractDiscountAssetAdapter
{
    public function assetType(): string
    {
        return 'coupon';
    }

    public function normalize(array $asset, array $context = []): array
    {
        return [
            'asset_type' => $this->assetType(),
            'asset_no' => (string) ($asset['benefit_no'] ?? $asset['asset_no'] ?? ''),
            'deduct_amount' => (string) ($asset['remaining_amount'] ?? $asset['deduct_amount'] ?? '0.00'),
            'source' => 'benefit',
        ] + $asset;
    }

    public function isEligible(array $asset, array $context = []): bool
    {
        return ($asset['asset_type'] ?? $asset['benefit_type'] ?? null) === 'coupon';
    }
}
