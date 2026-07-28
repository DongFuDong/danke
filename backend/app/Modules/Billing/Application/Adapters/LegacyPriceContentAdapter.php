<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Adapters;

use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use App\Modules\PricingCenter\Application\Mappers\LegacyStorePriceMapper;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;

class LegacyPriceContentAdapter
{
    public function __construct(
        private readonly LegacyWashPriceAdapter $legacyWashPriceAdapter,
        private readonly ?LegacyStorePriceMapper $legacyStorePriceMapper = null,
    ) {
    }

    /**
     * @param array<string, mixed> $legacyPriceContent
     */
    public function adapt(array $legacyPriceContent): PriceRuleAggregate
    {
        $washAggregate = $this->legacyWashPriceAdapter->adapt($legacyPriceContent['wash_prices'] ?? []);
        $packagePrices = [];

        foreach (($legacyPriceContent['store_prices'] ?? []) as $legacyStorePrice) {
            $mapped = $this->legacyStorePriceMapper()->map($legacyStorePrice);
            $packagePrices[] = new PackagePrice(
                id: null,
                scopeType: (string) $mapped['scope_type'],
                storeId: $mapped['store_id'],
                businessType: (string) $mapped['business_type'],
                planName: (string) $mapped['plan_name'],
                durationMinutes: (int) ($mapped['duration_minutes'] ?? 0),
                salePrice: (string) $mapped['sale_price'],
                enabled: (bool) ($mapped['enabled'] ?? true),
                sortOrder: (int) ($mapped['sort_order'] ?? 0),
                version: (int) ($mapped['version'] ?? 1),
                legacyStorePriceId: $mapped['legacy_store_price_id'] ?? null,
                meta: $mapped['meta'] ?? null,
            );
        }

        return new PriceRuleAggregate(
            rules: $washAggregate->rules,
            segments: $washAggregate->segments,
            packagePrices: $packagePrices,
            depositRules: $washAggregate->depositRules,
            metadata: [
                'legacy_price_content' => true,
            ],
        );
    }

    private function legacyStorePriceMapper(): LegacyStorePriceMapper
    {
        return $this->legacyStorePriceMapper ?? new LegacyStorePriceMapper();
    }
}
