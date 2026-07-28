<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\AssetAdapters;

class ThirdPartyVoucherAssetAdapter extends AbstractDiscountAssetAdapter
{
    public function assetType(): string
    {
        return 'third_party_voucher';
    }

    public function normalize(array $asset, array $context = []): array
    {
        return [
            'asset_type' => $this->assetType(),
            'asset_no' => (string) ($asset['voucher_code'] ?? $asset['asset_no'] ?? ''),
            'deduct_amount' => (string) ($asset['amount'] ?? $asset['deduct_amount'] ?? '0.00'),
            'channel_type' => (string) ($asset['channel_type'] ?? ''),
            'source' => 'third_party_coupon',
        ] + $asset;
    }

    public function isEligible(array $asset, array $context = []): bool
    {
        return ($asset['successful'] ?? true) === true
            && (float) ($asset['amount'] ?? $asset['deduct_amount'] ?? 0) > 0;
    }
}
