<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Application\Services\SettlementWalletService;
use PHPUnit\Framework\TestCase;

class SettlementWalletServiceTest extends TestCase
{
    public function test_post_is_idempotent_and_does_not_credit_settlement_wallet_twice(): void
    {
        $service = new SettlementWalletService();

        $first = $service->post([
            'franchisee_id' => 2001,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '100.00',
            'source_module' => 'settlement',
            'source_type' => 'posting',
            'source_id' => 'STE-1001',
            'idempotency_key' => 'settlement:posting:STE-1001',
        ]);
        $second = $service->post([
            'franchisee_id' => 2001,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '100.00',
            'source_module' => 'settlement',
            'source_type' => 'posting',
            'source_id' => 'STE-1001',
            'idempotency_key' => 'settlement:posting:STE-1001',
        ]);

        $snapshot = $service->snapshot(2001, 'settlement');

        $this->assertSame($first['id'], $second['id']);
        $this->assertNotNull($snapshot);
        $this->assertSame('100.00', $snapshot['available_balance']);
        $this->assertSame('0.00', $snapshot['frozen_balance']);
        $this->assertTrue($snapshot['separate_from_member_wallet_transactions']);
        $this->assertCount(1, $service->transactions());
    }
}
