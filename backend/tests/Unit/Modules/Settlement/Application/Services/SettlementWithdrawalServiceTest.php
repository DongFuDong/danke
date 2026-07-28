<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Application\Services\SettlementWalletService;
use App\Modules\Settlement\Application\Services\SettlementWithdrawalService;
use PHPUnit\Framework\TestCase;

class SettlementWithdrawalServiceTest extends TestCase
{
    public function test_rejecting_withdraw_request_releases_frozen_balance_back_to_available(): void
    {
        $walletService = new SettlementWalletService();
        $walletService->post([
            'franchisee_id' => 3001,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '200.00',
            'idempotency_key' => 'seed:settlement:3001',
            'source_module' => 'seed',
            'source_type' => 'opening_balance',
            'source_id' => 'OPEN-3001',
        ]);

        $withdrawalService = new SettlementWithdrawalService($walletService);

        $request = $withdrawalService->apply([
            'request_no' => 'WD-3001',
            'franchisee_id' => 3001,
            'wallet_type' => 'settlement',
            'amount' => '120.00',
            'fee_amount' => '2.00',
            'idempotency_key' => 'withdraw:request:WD-3001',
        ]);
        $afterApply = $walletService->snapshot(3001, 'settlement');
        $rejected = $withdrawalService->reject('WD-3001', 'manual review rejected');
        $afterReject = $walletService->snapshot(3001, 'settlement');

        $this->assertSame('pending_review', $request['status']);
        $this->assertNotNull($afterApply);
        $this->assertSame('80.00', $afterApply['available_balance']);
        $this->assertSame('120.00', $afterApply['frozen_balance']);
        $this->assertSame('rejected', $rejected['status']);
        $this->assertNotNull($afterReject);
        $this->assertSame('200.00', $afterReject['available_balance']);
        $this->assertSame('0.00', $afterReject['frozen_balance']);
        $this->assertCount(3, $walletService->transactions());
        $this->assertCount(2, $withdrawalService->logs());
    }
}
