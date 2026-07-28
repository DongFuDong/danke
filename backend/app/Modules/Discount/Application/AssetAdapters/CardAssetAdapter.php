<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\AssetAdapters;

class CardAssetAdapter extends AbstractDiscountAssetAdapter
{
    public function assetType(): string
    {
        return 'card';
    }

    public function normalize(array $asset, array $context = []): array
    {
        return [
            'asset_type' => $this->assetType(),
            'asset_no' => (string) ($asset['benefit_no'] ?? $asset['asset_no'] ?? ''),
            'deduct_amount' => (string) ($asset['remaining_amount'] ?? $asset['deduct_amount'] ?? '0.00'),
            'free_duration_seconds' => (int) ($asset['free_duration_seconds'] ?? $asset['remaining_minutes'] ?? 0) * 60,
            'source' => 'benefit',
        ] + $asset;
    }

    public function isEligible(array $asset, array $context = []): bool
    {
        return ($asset['asset_type'] ?? $asset['benefit_type'] ?? null) === 'card'
            || ($asset['benefit_type'] ?? null) === 'member_card';
    }
}
