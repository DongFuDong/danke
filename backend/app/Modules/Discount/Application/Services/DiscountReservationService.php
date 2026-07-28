<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\Services;

use App\Modules\Discount\Domain\AssetAdapters\DiscountAssetAdapter;
use App\Modules\Discount\Domain\DTO\DiscountReservationDTO;

class DiscountReservationService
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
    public function reserve(string $reservationNo, string $businessNo, array $assets, array $context = []): DiscountReservationDTO
    {
        $reserved = [];

        foreach ($assets as $asset) {
            $adapter = $this->adapterFor((string) ($asset['asset_type'] ?? ''));
            $reserved[] = ($adapter?->reserve($asset, $context) ?? $asset);
        }

        return new DiscountReservationDTO(
            reservationNo: $reservationNo,
            businessNo: $businessNo,
            status: 'reserved',
            assets: $reserved,
            context: $context,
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
