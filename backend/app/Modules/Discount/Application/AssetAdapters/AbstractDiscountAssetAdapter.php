<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\AssetAdapters;

use App\Modules\Discount\Domain\AssetAdapters\DiscountAssetAdapter;

abstract class AbstractDiscountAssetAdapter implements DiscountAssetAdapter
{
    public function reserve(array $asset, array $context = []): array
    {
        return $this->normalize($asset, $context) + [
            'reservation_status' => 'reserved',
        ];
    }

    public function apply(array $asset, array $context = []): array
    {
        return $this->normalize($asset, $context) + [
            'apply_status' => 'applied',
        ];
    }

    public function rollback(array $asset, array $context = []): array
    {
        return $this->normalize($asset, $context) + [
            'rollback_status' => 'rolled_back',
        ];
    }
}
