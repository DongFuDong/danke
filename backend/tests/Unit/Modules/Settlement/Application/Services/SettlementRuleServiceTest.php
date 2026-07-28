<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Application\Services\SettlementRuleService;
use PHPUnit\Framework\TestCase;

class SettlementRuleServiceTest extends TestCase
{
    public function test_freeze_version_increments_rule_version_and_keeps_frozen_snapshot(): void
    {
        $service = new SettlementRuleService();

        $first = $service->freezeVersion([
            'rule_code' => 'franchisee-default',
            'rule_name' => 'Franchisee Default',
            'platform_rate' => '0.15',
            'franchisee_rate' => '0.70',
            'agent_rate' => '0.15',
            'withdraw_fee_ratio' => '0.02',
        ]);
        $second = $service->freezeVersion([
            'rule_code' => 'franchisee-default',
            'rule_name' => 'Franchisee Default v2',
            'platform_rate' => '0.10',
            'franchisee_rate' => '0.75',
            'agent_rate' => '0.15',
            'withdraw_fee_ratio' => '0.03',
        ]);

        $this->assertSame(1, $first['version_no']);
        $this->assertSame(2, $second['version_no']);
        $this->assertSame('franchisee-default-v1', $first['version_tag']);
        $this->assertSame('franchisee-default-v2', $second['version_tag']);
        $this->assertSame('frozen', $second['status']);
        $this->assertSame('0.03', $second['withdraw_fee_ratio']);
        $this->assertCount(2, $service->versions());
        $this->assertCount(2, $service->logs());
    }
}
