<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\AssetAdapters;

class PrincipalBalanceAssetAdapter extends AbstractDiscountAssetAdapter
{
    public function assetType(): string
    {
        return 'principal_balance';
    }

    public function normalize(array $asset, array $context = []): array
    {
        return [
            'asset_type' => $this->assetType(),
            'asset_no' => (string) ($asset['wallet_account_no'] ?? 'principal-balance'),
            'deduct_amount' => (string) ($asset['principal_balance'] ?? $asset['deduct_amount'] ?? '0.00'),
            'source' => 'wallet',
        ] + $asset;
    }

    public function isEligible(array $asset, array $context = []): bool
    {
        return (float) ($asset['principal_balance'] ?? $asset['deduct_amount'] ?? 0) > 0;
    }
}
