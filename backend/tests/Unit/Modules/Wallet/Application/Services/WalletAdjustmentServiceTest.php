<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Settlement\Application\Services\SettlementWalletService;
use App\Modules\Wallet\Application\Projectors\AccountLedgerProjector;
use App\Modules\Wallet\Application\Services\WalletAdjustmentService;
use App\Modules\Wallet\Domain\DTO\WalletAdjustmentRequestDto;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class WalletAdjustmentServiceTest extends TestCase
{
    public function test_merchant_posting_adjustment_goes_through_approval_and_posts_settlement_wallet_ledger(): void
    {
        $settlementWalletService = new SettlementWalletService();
        $service = new WalletAdjustmentService(
            $settlementWalletService,
            new AccountLedgerProjector(),
        );

        $submitted = $service->submit(new WalletAdjustmentRequestDto(
            adjustmentNo: 'ADJ-2201',
            franchiseeId: 2201,
            walletType: 'settlement',
            adjustmentType: 'credit',
            amount: '66.00',
            reason: 'merchant income posting',
            sourceModule: 'merchant',
            sourceType: 'wallet_adjustment_request',
            sourceId: 'REQ-2201',
            idempotencyKey: 'wallet_adjustment:ADJ-2201',
            applicantId: 9001,
            occurredAt: new DateTimeImmutable('2026-06-05 12:00:00'),
        ));

        $approved = $service->approve('ADJ-2201', 9002, 'approved for posting');
        $snapshot = $settlementWalletService->snapshot(2201, 'settlement');

        $this->assertSame('pending_approval', $submitted['status']);
        $this->assertSame('approved', $approved['adjustment']['status']);
        $this->assertSame('66.00', $approved['transaction']['amount']);
        $this->assertSame('wallet_adjustment_credit', $approved['ledger']->businessType);
        $this->assertNotNull($snapshot);
        $this->assertSame('66.00', $snapshot['available_balance']);
        $this->assertCount(2, $service->logs());
    }
}
