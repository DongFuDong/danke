<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Settlement\Application\Services\SettlementWalletService;
use App\Modules\Wallet\Application\Projectors\AccountLedgerProjector;
use App\Modules\Wallet\Application\Services\MemberWalletAccountService;
use App\Modules\Wallet\Application\Services\MemberWalletLedgerService;
use App\Modules\Wallet\Application\Services\UnifiedLedgerQueryService;
use App\Modules\Wallet\Application\Services\WalletAdjustmentService;
use App\Modules\Wallet\Application\Services\WalletTransactionService;
use App\Modules\Wallet\Domain\DTO\UnifiedLedgerQueryDto;
use App\Modules\Wallet\Domain\DTO\WalletAdjustmentRequestDto;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class UnifiedLedgerQueryServiceTest extends TestCase
{
    public function test_query_service_filters_by_multiple_conditions_and_statistic_caliber(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();
        $projector = new AccountLedgerProjector();
        $memberLedgerService = new MemberWalletLedgerService(
            new WalletTransactionService($accountRepository, $transactionRepository),
            new MemberWalletAccountService($accountRepository),
            $projector,
        );

        $recharge = $memberLedgerService->postRecharge(
            userId: 901,
            franchiseeId: 1001,
            principalAmount: '100.00',
            giftAmount: '10.00',
            sourceModule: 'payment_center',
            sourceType: 'recharge_order_paid',
            sourceId: 'RCG-901',
            idempotencyKey: 'wallet:recharge:901',
        );
        $consume = $memberLedgerService->consume(
            userId: 901,
            franchiseeId: 1001,
            amount: '33.00',
            sourceModule: 'order_center',
            sourceType: 'balance_pay',
            sourceId: 'ORD-901',
            idempotencyKey: 'wallet:consume:901',
        );

        $settlementWalletService = new SettlementWalletService();
        $adjustmentService = new WalletAdjustmentService($settlementWalletService, $projector);
        $adjustment = $adjustmentService->submit(new WalletAdjustmentRequestDto(
            adjustmentNo: 'ADJ-1001',
            franchiseeId: 1001,
            walletType: 'settlement',
            adjustmentType: 'credit',
            amount: '88.00',
            reason: 'merchant posting top-up',
            sourceModule: 'merchant',
            sourceType: 'wallet_adjustment_request',
            sourceId: 'REQ-1001',
            idempotencyKey: 'wallet_adjustment:ADJ-1001',
            applicantId: 501,
            occurredAt: new DateTimeImmutable('2026-06-05 10:00:00'),
        ));
        $approved = $adjustmentService->approve($adjustment['adjustment_no'], 601, 'approved');

        $entries = [
            $recharge['ledger'],
            $consume['ledger'],
            $approved['ledger'],
        ];

        $queryService = new UnifiedLedgerQueryService();

        $financialArrival = $queryService->search($entries, new UnifiedLedgerQueryDto(
            franchiseeId: 1001,
            caliberKey: 'financial_arrival',
        ));
        $memberOnly = $queryService->search($entries, new UnifiedLedgerQueryDto(
            ledgerSide: 'member_wallet',
            userId: 901,
            businessTypes: ['recharge', 'consume'],
            keyword: 'order',
        ));

        $this->assertCount(2, $financialArrival['items']);
        $this->assertSame('198.00', $financialArrival['aggregates']['amount_total']);
        $this->assertCount(2, $memberOnly['items']);
        $this->assertSame(['member_wallet'], $memberOnly['aggregates']['ledger_sides']);
    }
}
