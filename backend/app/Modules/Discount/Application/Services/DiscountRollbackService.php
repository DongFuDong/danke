<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\Services;

use App\Modules\Discount\Domain\AssetAdapters\DiscountAssetAdapter;
use App\Modules\Discount\Domain\DTO\DiscountRollbackResultDTO;

class DiscountRollbackService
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
    public function rollback(string $businessNo, array $assets, array $context = []): DiscountRollbackResultDTO
    {
        $released = [];
        $idempotent = (bool) ($context['already_released'] ?? false);

        foreach ($assets as $asset) {
            $adapter = $this->adapterFor((string) ($asset['asset_type'] ?? ''));
            $released[] = ($adapter?->rollback($asset, $context) ?? $asset);
        }

        return new DiscountRollbackResultDTO(
            status: $idempotent ? 'idempotent' : 'rolled_back',
            businessNo: $businessNo,
            releasedAssets: $released,
            idempotent: $idempotent,
            metadata: $context,
        );
    }

    /**
     * @param list<array<string, mixed>> $assets
     * @param array<string, mixed> $context
     */
    public function release(string $businessNo, array $assets, array $context = []): DiscountRollbackResultDTO
    {
        return $this->rollback($businessNo, $assets, $context + ['release_reason' => 'unpaid']);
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
