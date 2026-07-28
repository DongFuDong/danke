<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Adapters;

use App\Modules\AdminConfig\Domain\DTO\DiscountConfigFormDTO;
use App\Modules\AdminConfig\Domain\DTO\PriceConfigFormDTO;
use App\Modules\AdminConfig\Domain\DTO\SettlementConfigFormDTO;
use App\Modules\PricingCenter\Application\Mappers\LegacyStorePriceMapper;
use App\Modules\PricingCenter\Application\Mappers\LegacyWashPriceMapper;
use App\Modules\Settlement\Application\Mappers\LegacySettlementMapper;
use App\Modules\Settlement\Application\Services\SettlementRuleService;

class LegacyAdminConfigAdapter
{
    public function __construct(
        private readonly LegacyWashPriceMapper $legacyWashPriceMapper,
        private readonly LegacyStorePriceMapper $legacyStorePriceMapper,
        private readonly LegacySettlementMapper $legacySettlementMapper,
        private readonly SettlementRuleService $settlementRuleService,
    ) {
    }

    /**
     * @param array<string, mixed> $legacyWashPrice
     */
    public function adaptWashPrice(array $legacyWashPrice): PriceConfigFormDTO
    {
        $mapped = $this->legacyWashPriceMapper->map($legacyWashPrice);

        return new PriceConfigFormDTO(
            scope: [
                'scope_type' => $mapped['rule']['scope_type'],
                'store_id' => $mapped['rule']['store_id'],
                'category_id' => $mapped['rule']['category_id'],
            ],
            segments: [$mapped['segment']],
            packages: [],
            meta: [
                'legacy_source' => 'wash_price',
                'rule' => $mapped['rule'],
                'deposit_rule' => $mapped['deposit_rule'],
            ],
        );
    }

    /**
     * @param array<string, mixed> $legacyStorePrice
     */
    public function adaptStorePrice(array $legacyStorePrice): PriceConfigFormDTO
    {
        $mapped = $this->legacyStorePriceMapper->map($legacyStorePrice);

        return new PriceConfigFormDTO(
            scope: [
                'scope_type' => $mapped['scope_type'],
                'store_id' => $mapped['store_id'],
            ],
            segments: [],
            packages: [[
                'package_code' => sprintf('STORE-PKG-%s', (string) ($mapped['legacy_store_price_id'] ?? 'draft')),
                'plan_name' => $mapped['plan_name'],
                'duration_minutes' => $mapped['duration_minutes'],
                'sale_price' => $mapped['sale_price'],
                'enabled' => $mapped['enabled'],
            ]],
            meta: [
                'legacy_source' => 'store_price',
                'raw' => $mapped,
            ],
        );
    }

    /**
     * @param array<string, mixed> $legacyCoupon
     */
    public function adaptCoupon(array $legacyCoupon): DiscountConfigFormDTO
    {
        return new DiscountConfigFormDTO(
            scope: [
                'scope_type' => 'store',
                'store_id' => $this->intOrNull($legacyCoupon['store_id'] ?? null),
            ],
            couponRules: [[
                'campaign_code' => sprintf('COUPON-%s', (string) ($legacyCoupon['id'] ?? 'draft')),
                'coupon_amount' => $this->decimal($legacyCoupon['coupon'] ?? $legacyCoupon['money'] ?? '0.00'),
                'threshold_amount' => $this->decimal($legacyCoupon['full_money'] ?? '0.00'),
                'effective_days' => $this->intOrNull($legacyCoupon['days'] ?? null) ?? 0,
            ]],
            rechargeRules: [],
            meta: [
                'legacy_source' => 'coupon',
                'raw' => $legacyCoupon,
            ],
        );
    }

    /**
     * @param array<string, mixed> $legacyRecharge
     */
    public function adaptRecharge(array $legacyRecharge): DiscountConfigFormDTO
    {
        return new DiscountConfigFormDTO(
            scope: [
                'scope_type' => 'store',
                'store_id' => $this->intOrNull($legacyRecharge['store_id'] ?? null),
            ],
            couponRules: [],
            rechargeRules: [[
                'package_code' => sprintf('RECHARGE-%s', (string) ($legacyRecharge['id'] ?? 'draft')),
                'recharge_amount' => $this->decimal($legacyRecharge['recharge'] ?? $legacyRecharge['price'] ?? '0.00'),
                'gift_amount' => $this->decimal($legacyRecharge['gift_money'] ?? '0.00'),
                'gift_coupon_count' => $this->intOrNull($legacyRecharge['coupon_num'] ?? null) ?? 0,
            ]],
            meta: [
                'legacy_source' => 'recharge',
                'raw' => $legacyRecharge,
            ],
        );
    }

    /**
     * @param array<string, mixed> $legacyComRow
     * @param array<string, mixed>|null $legacyStaffStoreRow
     */
    public function adaptSettlement(array $legacyComRow, ?array $legacyStaffStoreRow = null): SettlementConfigFormDTO
    {
        $mapped = $this->legacySettlementMapper->mapHyCom($legacyComRow);
        $legacyRule = $this->settlementRuleService->legacyMapping($legacyComRow, $legacyStaffStoreRow);

        return new SettlementConfigFormDTO(
            scope: [
                'scope_type' => 'franchisee',
                'franchisee_id' => $this->intOrNull($legacyComRow['id'] ?? null),
            ],
            profitSharing: [
                'platform_rate' => $this->decimal($legacyComRow['platform_ratio'] ?? '0.00'),
                'franchisee_rate' => $this->decimal($legacyRule['franchisee_rate'] ?? '0.00'),
                'agent_rate' => $this->decimal($legacyRule['agent_rate'] ?? '0.00'),
            ],
            withdrawal: [
                'withdraw_fee_ratio' => $this->decimal($legacyRule['withdraw_fee_ratio'] ?? '0.00'),
                'agent_withdraw_fee_ratio' => $this->decimal($legacyRule['agent_withdraw_fee_ratio'] ?? '0.00'),
            ],
            meta: [
                'legacy_source' => 'sell_ratio',
                'hy_com' => $mapped,
                'legacy_rule' => $legacyRule,
            ],
        );
    }

    private function intOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    private function decimal(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        return '0.00';
    }
}
