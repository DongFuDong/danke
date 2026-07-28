<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Adapters;

use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use App\Modules\PricingCenter\Application\Mappers\LegacyWashPriceMapper;
use App\Modules\PricingCenter\Domain\Entities\DepositRule;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;

class LegacyWashPriceAdapter
{
    public function __construct(
        private readonly ?LegacyWashPriceMapper $legacyWashPriceMapper = null,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $legacyWashPrices
     */
    public function adapt(array $legacyWashPrices): PriceRuleAggregate
    {
        $rules = [];
        $segments = [];
        $depositRules = [];

        foreach ($legacyWashPrices as $legacyWashPrice) {
            $mapped = $this->legacyWashPriceMapper()->map($legacyWashPrice);
            $rules[] = new PriceRule(
                id: null,
                ruleNo: (string) $mapped['rule']['rule_no'],
                scopeType: (string) $mapped['rule']['scope_type'],
                storeId: $mapped['rule']['store_id'],
                categoryId: $mapped['rule']['category_id'],
                roomId: $mapped['rule']['room_id'],
                businessType: (string) $mapped['rule']['business_type'],
                version: (int) ($mapped['rule']['version'] ?? 1),
                enabled: (bool) ($mapped['rule']['enabled'] ?? true),
                priority: (int) ($mapped['rule']['priority'] ?? 0),
                meta: $mapped['rule']['meta'] ?? null,
                billingStrategy: (string) ($mapped['rule']['billing_strategy'] ?? 'minute'),
            );
            $segments[] = new PriceSegment(
                id: null,
                priceRuleId: null,
                startTime: (string) $mapped['segment']['start_time'],
                endTime: (string) $mapped['segment']['end_time'],
                durationSeconds: (int) ($mapped['segment']['duration_seconds'] ?? 0),
                hourlyPrice: (string) $mapped['segment']['hourly_price'],
                pricePerSecondCent: (string) $mapped['segment']['price_per_second_cent'],
                depositAmount: (string) ($mapped['segment']['deposit_amount'] ?? '0.00'),
                minimumChargeAmount: (string) ($mapped['segment']['minimum_charge_amount'] ?? '0.00'),
                minimumChargeDurationSeconds: (int) ($mapped['segment']['minimum_charge_duration_seconds'] ?? 0),
                waiverDurationMinutes: $mapped['segment']['waiver_duration_minutes'] ?? [],
                sortOrder: (int) ($mapped['segment']['sort_order'] ?? 0),
                legacyWashPriceId: $mapped['segment']['legacy_wash_price_id'] ?? null,
                meta: $mapped['segment']['meta'] ?? null,
                weekday: isset($mapped['segment']['weekday']) ? (int) $mapped['segment']['weekday'] : null,
                enabled: (bool) ($mapped['segment']['enabled'] ?? true),
                priceType: (string) ($mapped['segment']['price_type'] ?? 'minute'),
                packagePrice: isset($mapped['segment']['package_price']) ? (string) $mapped['segment']['package_price'] : null,
                packageMinutes: isset($mapped['segment']['package_minutes']) ? (int) $mapped['segment']['package_minutes'] : null,
            );
            $depositRules[] = new DepositRule(
                id: null,
                scopeType: (string) $mapped['deposit_rule']['scope_type'],
                storeId: $mapped['deposit_rule']['store_id'],
                categoryId: $mapped['deposit_rule']['category_id'],
                roomId: $mapped['deposit_rule']['room_id'],
                depositAmount: (string) $mapped['deposit_rule']['deposit_amount'],
                depositMode: (string) ($mapped['deposit_rule']['deposit_mode'] ?? 'required'),
                waiverDurationMinutes: $mapped['deposit_rule']['waiver_duration_minutes'] ?? [],
                version: (int) ($mapped['deposit_rule']['version'] ?? 1),
                enabled: (bool) ($mapped['deposit_rule']['enabled'] ?? true),
                meta: $mapped['deposit_rule']['meta'] ?? null,
            );
        }

        return new PriceRuleAggregate(
            rules: $rules,
            segments: $segments,
            depositRules: $depositRules,
        );
    }

    private function legacyWashPriceMapper(): LegacyWashPriceMapper
    {
        return $this->legacyWashPriceMapper ?? new LegacyWashPriceMapper();
    }
}
