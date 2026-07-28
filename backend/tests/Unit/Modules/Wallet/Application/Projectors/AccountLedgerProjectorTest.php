<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Projectors;

use App\Modules\Settlement\Application\Services\SettlementWalletService;
use App\Modules\Settlement\Application\Services\SettlementWithdrawalService;
use App\Modules\Wallet\Application\Projectors\AccountLedgerProjector;
use App\Modules\Wallet\Application\Services\MemberWalletAccountService;
use App\Modules\Wallet\Application\Services\MemberWalletLedgerService;
use App\Modules\Wallet\Application\Services\WalletTransactionService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Wallet\Application\Services\InMemoryWalletAccountRepository;
use Tests\Unit\Modules\Wallet\Application\Services\InMemoryWalletTransactionRepository;

class AccountLedgerProjectorTest extends TestCase
{
    public function test_rebuild_is_idempotent_and_keeps_member_wallet_and_settlement_wallet_isolated(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();
        $projector = new AccountLedgerProjector();
        $memberLedgerService = new MemberWalletLedgerService(
            new WalletTransactionService($accountRepository, $transactionRepository),
            new MemberWalletAccountService($accountRepository),
            $projector,
        );

        $memberRecharge = $memberLedgerService->postRecharge(
            userId: 801,
            franchiseeId: 901,
            principalAmount: '120.00',
            giftAmount: '0.00',
            sourceModule: 'payment_center',
            sourceType: 'recharge_order_paid',
            sourceId: 'RCG-801',
            idempotencyKey: 'wallet:recharge:801',
        );

        $settlementWalletService = new SettlementWalletService();
        $settlementPosting = $settlementWalletService->post([
            'franchisee_id' => 901,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '88.00',
            'source_module' => 'settlement',
            'source_type' => 'order_settlement',
            'source_id' => 'SET-901',
            'idempotency_key' => 'settlement:posting:901',
        ]);

        $first = $projector->rebuild(
            memberTransactions: [$memberRecharge['transaction']],
            settlementTransactions: [$settlementPosting, $settlementPosting],
        );
        $second = $projector->rebuild(
            memberTransactions: [$memberRecharge['transaction']],
            settlementTransactions: [$settlementPosting],
        );
        $memberAccount = $accountRepository->findByUserAndFranchisee(801, 901);
        $settlementSnapshot = $settlementWalletService->snapshot(901, 'settlement');

        $this->assertCount(2, $first);
        $this->assertCount(2, $second);
        $this->assertSame($first[0]->ledgerEntryNo, $second[0]->ledgerEntryNo);
        $this->assertSame($first[1]->ledgerEntryNo, $second[1]->ledgerEntryNo);
        $this->assertNotNull($memberAccount);
        $this->assertSame('120.00', $memberAccount?->totalBalance);
        $this->assertNotNull($settlementSnapshot);
        $this->assertSame('88.00', $settlementSnapshot['available_balance']);
        $this->assertTrue($settlementSnapshot['separate_from_member_wallet_transactions']);
        $this->assertSame('member_wallet', $first[0]->ledgerSide);
        $this->assertSame('settlement_wallet', $first[1]->ledgerSide);
    }

    public function test_withdraw_freeze_release_and_payout_transactions_are_projected_into_unified_ledger(): void
    {
        $projector = new AccountLedgerProjector();
        $settlementWalletService = new SettlementWalletService();
        $settlementWalletService->post([
            'franchisee_id' => 902,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '200.00',
            'source_module' => 'settlement',
            'source_type' => 'opening_balance',
            'source_id' => 'OPEN-902',
            'idempotency_key' => 'settlement:opening:902',
        ]);

        $withdrawalService = new SettlementWithdrawalService($settlementWalletService);
        $withdrawalService->apply([
            'request_no' => 'WD-902-A',
            'franchisee_id' => 902,
            'wallet_type' => 'settlement',
            'amount' => '60.00',
            'fee_amount' => '1.00',
            'idempotency_key' => 'withdraw:request:WD-902-A',
        ]);
        $withdrawalService->reject('WD-902-A', 'first review rejected');

        $withdrawalService->apply([
            'request_no' => 'WD-902-B',
            'franchisee_id' => 902,
            'wallet_type' => 'settlement',
            'amount' => '80.00',
            'fee_amount' => '2.00',
            'idempotency_key' => 'withdraw:request:WD-902-B',
        ]);
        $withdrawalService->markPayoutSucceeded('WD-902-B', 'EXT-902');

        $entries = array_map(
            static fn (array $transaction) => $projector->projectSettlementTransaction($transaction),
            $settlementWalletService->transactions(),
        );
        $businessTypes = array_map(
            static fn ($entry) => $entry->businessType,
            $entries,
        );

        $this->assertContains('withdraw_freeze', $businessTypes);
        $this->assertContains('withdraw_release', $businessTypes);
        $this->assertContains('withdraw_payout', $businessTypes);
    }
}
