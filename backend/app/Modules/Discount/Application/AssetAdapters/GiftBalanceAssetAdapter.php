<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\AssetAdapters;

class GiftBalanceAssetAdapter extends AbstractDiscountAssetAdapter
{
    public function assetType(): string
    {
        return 'gift_balance';
    }

    public function normalize(array $asset, array $context = []): array
    {
        return [
            'asset_type' => $this->assetType(),
            'asset_no' => (string) ($asset['wallet_account_no'] ?? 'gift-balance'),
            'deduct_amount' => (string) ($asset['gift_balance'] ?? $asset['deduct_amount'] ?? '0.00'),
            'source' => 'wallet',
        ] + $asset;
    }

    public function isEligible(array $asset, array $context = []): bool
    {
        return (float) ($asset['gift_balance'] ?? $asset['deduct_amount'] ?? 0) > 0;
    }
}
