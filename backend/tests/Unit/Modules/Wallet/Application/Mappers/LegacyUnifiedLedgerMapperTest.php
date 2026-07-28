<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Mappers;

use App\Modules\Wallet\Application\Mappers\LegacyUnifiedLedgerMapper;
use PHPUnit\Framework\TestCase;

class LegacyUnifiedLedgerMapperTest extends TestCase
{
    public function test_table_relations_cover_required_legacy_wallet_and_settlement_tables(): void
    {
        $mapper = new LegacyUnifiedLedgerMapper();

        $relations = $mapper->tableRelations();

        $this->assertArrayHasKey('balance', $relations);
        $this->assertArrayHasKey('member_balance', $relations);
        $this->assertArrayHasKey('balance_detail', $relations);
        $this->assertArrayHasKey('com_balance', $relations);
        $this->assertArrayHasKey('com_commission', $relations);
        $this->assertArrayHasKey('com_withdraw', $relations);
    }

    public function test_member_wallet_and_settlement_legacy_rows_map_to_new_targets(): void
    {
        $mapper = new LegacyUnifiedLedgerMapper();

        $balance = $mapper->mapBalanceRow([
            'id' => 11,
            'member_id' => 101,
            'com_id' => 201,
            'balance' => '50.00',
            'gift_balance' => '10.00',
        ]);
        $memberBalance = $mapper->mapMemberBalanceRow([
            'id' => 22,
            'balance_id' => 11,
            'member_id' => 101,
            'com_id' => 201,
            'cate' => 1,
            'number' => '18.00',
            'old' => '60.00',
            'surplus' => '42.00',
        ]);
        $balanceDetail = $mapper->mapBalanceDetailRow([
            'id' => 33,
            'member_id' => 101,
            'com_id' => 201,
            'money' => '8.80',
            'remark' => 'legacy detail',
        ]);
        $comBalance = $mapper->mapComBalanceRow([
            'id' => 44,
            'com_id' => 301,
            'order_no' => 'CB-301',
            'money' => '66.00',
            'is_agent' => 0,
        ]);

        $this->assertSame('wallet_accounts', $balance['target_table']);
        $this->assertSame('50.00', $balance['wallet_account']['principal_balance']);
        $this->assertSame('wallet_transactions', $memberBalance['target_table']);
        $this->assertSame('18.00', $memberBalance['amount']);
        $this->assertTrue($balanceDetail['projection_only']);
        $this->assertSame('franchisee_wallet_transactions', $comBalance['target_table']);
    }
}
