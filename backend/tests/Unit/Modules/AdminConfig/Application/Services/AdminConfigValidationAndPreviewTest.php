<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\AdminConfig\Application\Services;

use App\Modules\AdminConfig\Application\Adapters\LegacyAdminConfigAdapter;
use App\Modules\AdminConfig\Application\Services\ConfigPreviewService;
use App\Modules\AdminConfig\Application\Validators\DiscountConfigValidator;
use App\Modules\AdminConfig\Application\Validators\PriceConfigValidator;
use App\Modules\AdminConfig\Application\Validators\ScopeConflictValidator;
use App\Modules\AdminConfig\Application\Validators\SettlementConfigValidator;
use App\Modules\Billing\Application\Services\BillingApplicationService;
use App\Modules\Settlement\Application\Mappers\LegacySettlementMapper;
use App\Modules\Settlement\Application\Services\SettlementCalculator;
use App\Modules\Settlement\Application\Services\SettlementRuleService;
use App\Modules\PricingCenter\Application\Mappers\LegacyStorePriceMapper;
use App\Modules\PricingCenter\Application\Mappers\LegacyWashPriceMapper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AdminConfigValidationAndPreviewTest extends TestCase
{
    public function test_overlapping_time_periods_are_rejected(): void
    {
        $validator = new PriceConfigValidator(new ScopeConflictValidator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('price.time_periods contains overlapping time periods.');

        $validator->validate([
            'scope' => ['scope_type' => 'store', 'store_id' => 3001],
            'segments' => [
                ['start_time' => '08:00:00', 'end_time' => '10:00:00'],
                ['start_time' => '09:30:00', 'end_time' => '11:00:00'],
            ],
        ]);
    }

    public function test_duplicate_packages_are_rejected(): void
    {
        $validator = new DiscountConfigValidator(new ScopeConflictValidator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('packages contain duplicated package definitions.');

        $validator->validate([
            'scope' => ['scope_type' => 'store', 'store_id' => 3001],
            'recharge_rules' => [
                ['package_code' => 'RCG-001'],
                ['package_code' => 'RCG-001'],
            ],
            'campaign_windows' => [
                ['start_time' => '09:00:00', 'end_time' => '10:00:00'],
            ],
        ]);
    }

    public function test_settlement_rates_and_withdraw_fee_ranges_are_validated(): void
    {
        $validator = new SettlementConfigValidator(new ScopeConflictValidator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('profit sharing ratios cannot exceed 100%.');

        $validator->validate([
            'scope' => ['scope_type' => 'franchisee', 'franchisee_id' => 2001],
            'platform_rate' => '40',
            'franchisee_rate' => '40',
            'agent_rate' => '30',
            'withdraw_fee_ratio' => '2.5',
        ]);
    }

    public function test_withdraw_fee_ratio_out_of_range_is_rejected(): void
    {
        $validator = new SettlementConfigValidator(new ScopeConflictValidator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('withdraw_fee_ratio must stay between 0 and 100.');

        $validator->validate([
            'scope' => ['scope_type' => 'franchisee', 'franchisee_id' => 2001],
            'platform_rate' => '10',
            'franchisee_rate' => '80',
            'agent_rate' => '10',
            'withdraw_fee_ratio' => '120',
        ]);
    }

    public function test_preview_can_generate_price_breakdown_and_profit_sharing_diff_summary(): void
    {
        $billingApplicationService = $this->createMock(BillingApplicationService::class);
        $billingApplicationService
            ->method('previewBeforeOrderCreate')
            ->willReturn([
                'billing_result' => [
                    'final_amount' => '100.00',
                    'principal_balance_paid_amount' => '0.00',
                    'gift_balance_paid_amount' => '0.00',
                ],
                'price_breakdown' => [
                    'summary' => ['final_amount' => '100.00'],
                    'lines' => [
                        ['code' => 'package_price', 'amount' => '100.00'],
                    ],
                ],
            ]);
        $billingApplicationService
            ->method('preview')
            ->willReturn([
                'final_amount' => '100.00',
                'matched_rule_scope' => 'store',
            ]);

        $service = new ConfigPreviewService(
            $billingApplicationService,
            new SettlementCalculator()
        );

        $result = $service->preview([
            'quote_payload' => [
                'store_id' => 3001,
                'start_at' => '2026-06-06 10:00:00',
                'end_at' => '2026-06-06 12:00:00',
            ],
            'baseline_settlement_rule' => [
                'rule_code' => 'SETTLE-BASE',
                'platform_rate' => '0.10',
                'franchisee_rate' => '0.80',
                'agent_rate' => '0.10',
            ],
            'candidate_settlement_rule' => [
                'rule_code' => 'SETTLE-CAND',
                'platform_rate' => '0.20',
                'franchisee_rate' => '0.70',
                'agent_rate' => '0.10',
            ],
        ]);

        $this->assertSame('config_preview', $result['surface']);
        $this->assertSame('100.00', $result['price_breakdown']['summary']['final_amount']);
        $this->assertSame(['platform_amount', 'franchisee_amount'], $result['settlement_preview']['diff_summary']['changed_fields']);
        $this->assertSame('10.00', $result['settlement_preview']['diff_summary']['platform_delta']);
        $this->assertSame('-10.00', $result['settlement_preview']['diff_summary']['franchisee_delta']);
    }

    public function test_legacy_field_adapter_maps_price_discount_and_settlement_payloads(): void
    {
        $adapter = new LegacyAdminConfigAdapter(
            new LegacyWashPriceMapper(),
            new LegacyStorePriceMapper(),
            new LegacySettlementMapper(),
            new SettlementRuleService(),
        );

        $washPrice = $adapter->adaptWashPrice([
            'id' => 11,
            'store_id' => 3001,
            'carport_cate_id' => 91,
            'start' => '08:00:00',
            'end' => '12:00:00',
            'price' => '68.00',
            'yajin' => '30.00',
        ])->toArray();
        $storePrice = $adapter->adaptStorePrice([
            'id' => 12,
            'store_id' => 3001,
            'plan_name' => '2 hours',
            'plan_time' => 120,
            'plan_price' => '88.00',
            'status' => 1,
        ])->toArray();
        $coupon = $adapter->adaptCoupon([
            'id' => 13,
            'store_id' => 3001,
            'coupon' => '20.00',
            'full_money' => '100.00',
        ])->toArray();
        $recharge = $adapter->adaptRecharge([
            'id' => 14,
            'store_id' => 3001,
            'recharge' => '200.00',
            'gift_money' => '20.00',
            'coupon_num' => 2,
        ])->toArray();
        $settlement = $adapter->adaptSettlement([
            'id' => 2001,
            'sell_ratio' => '0.80',
            'agent_sell_ratio' => '0.10',
            'withdraw_ratio' => '0.02',
        ])->toArray();

        $this->assertSame('category', $washPrice['scope']['scope_type']);
        $this->assertSame('STORE-PKG-12', $storePrice['packages'][0]['package_code']);
        $this->assertSame('20.00', $coupon['coupon_rules'][0]['coupon_amount']);
        $this->assertSame('200.00', $recharge['recharge_rules'][0]['recharge_amount']);
        $this->assertSame('0.80', $settlement['profit_sharing']['franchisee_rate']);
    }
}
