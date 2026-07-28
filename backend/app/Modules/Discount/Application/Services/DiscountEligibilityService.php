<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\Services;

use App\Modules\Discount\Domain\AssetAdapters\DiscountAssetAdapter;

class DiscountEligibilityService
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
     * @return array{eligible:list<array<string, mixed>>, rejected:list<array<string, mixed>>}
     */
    public function check(array $assets, array $context = []): array
    {
        $eligible = [];
        $rejected = [];

        foreach ($assets as $asset) {
            $adapter = $this->adapterFor((string) ($asset['asset_type'] ?? $asset['benefit_type'] ?? ''));
            if ($adapter === null || ! $adapter->isEligible($asset, $context)) {
                $rejected[] = ($adapter?->normalize($asset, $context) ?? $asset) + ['reason' => 'not_eligible'];
                continue;
            }

            $eligible[] = $adapter->normalize($asset, $context);
        }

        return [
            'eligible' => $eligible,
            'rejected' => $rejected,
        ];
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
