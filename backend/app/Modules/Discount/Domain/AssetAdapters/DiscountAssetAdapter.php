<?php

declare(strict_types=1);

namespace App\Modules\Discount\Domain\AssetAdapters;

interface DiscountAssetAdapter
{
    public function assetType(): string;

    /**
     * @param array<string, mixed> $asset
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function normalize(array $asset, array $context = []): array;

    /**
     * @param array<string, mixed> $asset
     * @param array<string, mixed> $context
     */
    public function isEligible(array $asset, array $context = []): bool;

    /**
     * @param array<string, mixed> $asset
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function reserve(array $asset, array $context = []): array;

    /**
     * @param array<string, mixed> $asset
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function apply(array $asset, array $context = []): array;

    /**
     * @param array<string, mixed> $asset
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function rollback(array $asset, array $context = []): array;
}
