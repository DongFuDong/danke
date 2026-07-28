<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Application\Services\SettlementWalletReadFacade;
use App\Modules\Settlement\Application\Services\SettlementWalletService;
use PHPUnit\Framework\TestCase;

class SettlementWalletReadFacadeTest extends TestCase
{
    public function test_facade_maps_merchant_and_agent_legacy_wallet_names_to_franchisee_wallet_snapshots(): void
    {
        $service = new SettlementWalletService();
        $service->post([
            'franchisee_id' => 1101,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '99.00',
            'source_module' => 'settlement',
            'source_type' => 'posting',
            'source_id' => 'SET-1101',
            'idempotency_key' => 'settlement:1101:settlement',
        ]);
        $service->post([
            'franchisee_id' => 1101,
            'wallet_type' => 'agent',
            'transaction_type' => 'credit',
            'amount' => '12.00',
            'source_module' => 'settlement',
            'source_type' => 'posting',
            'source_id' => 'AGT-1101',
            'idempotency_key' => 'settlement:1101:agent',
        ]);

        $facade = new SettlementWalletReadFacade($service);
        $merchantWallet = $facade->merchantWalletSnapshot(1101);
        $agentWallet = $facade->agentWalletSnapshot(1101);

        $this->assertSame('franchisee_wallets', $merchantWallet['storage_table']);
        $this->assertSame('settlement', $merchantWallet['wallet_type']);
        $this->assertSame('99.00', $merchantWallet['available_balance']);
        $this->assertTrue($merchantWallet['separate_from_member_wallet_transactions']);
        $this->assertSame('agent', $agentWallet['wallet_type']);
        $this->assertSame('12.00', $agentWallet['available_balance']);
    }
}
