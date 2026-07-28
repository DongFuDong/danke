<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Application\Projectors\AccountLedgerProjector;
use App\Modules\Wallet\Application\Services\MemberWalletAccountService;
use App\Modules\Wallet\Application\Services\MemberWalletLedgerService;
use App\Modules\Wallet\Application\Services\WalletTransactionService;
use PHPUnit\Framework\TestCase;

class MemberWalletLedgerServiceTest extends TestCase
{
    public function test_recharge_posting_creates_wallet_transaction_and_unified_ledger_entry(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();
        $service = new MemberWalletLedgerService(
            new WalletTransactionService($accountRepository, $transactionRepository),
            new MemberWalletAccountService($accountRepository),
            new AccountLedgerProjector(),
        );

        $result = $service->postRecharge(
            userId: 701,
            franchiseeId: 801,
            principalAmount: '200.00',
            giftAmount: '30.00',
            sourceModule: 'payment_center',
            sourceType: 'recharge_order_paid',
            sourceId: 'RCG-701',
            idempotencyKey: 'wallet:recharge:RCG-701',
        );

        $account = $accountRepository->findByUserAndFranchisee(701, 801);

        $this->assertNotNull($account);
        $this->assertSame('200.00', $account?->principalBalance);
        $this->assertSame('30.00', $account?->giftBalance);
        $this->assertSame('230.00', $account?->totalBalance);
        $this->assertSame('member_wallet', $result['ledger']->ledgerSide);
        $this->assertSame('recharge', $result['ledger']->businessType);
        $this->assertSame(['wallet_balance', 'financial_arrival'], $result['ledger']->caliberKeys);
    }

    public function test_continuous_deduction_keeps_b15_proportional_principal_gift_strategy(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();
        $service = new MemberWalletLedgerService(
            new WalletTransactionService($accountRepository, $transactionRepository),
            new MemberWalletAccountService($accountRepository),
            new AccountLedgerProjector(),
        );

        $service->postRecharge(
            userId: 702,
            franchiseeId: 802,
            principalAmount: '100.00',
            giftAmount: '50.00',
            sourceModule: 'seed',
            sourceType: 'opening_recharge',
            sourceId: 'OPEN-702',
            idempotencyKey: 'wallet:seed:702',
        );

        $first = $service->consume(
            userId: 702,
            franchiseeId: 802,
            amount: '30.00',
            sourceModule: 'order_center',
            sourceType: 'balance_pay',
            sourceId: 'ORD-702-1',
            idempotencyKey: 'wallet:consume:702:1',
        );
        $second = $service->consume(
            userId: 702,
            franchiseeId: 802,
            amount: '45.00',
            sourceModule: 'order_center',
            sourceType: 'balance_pay',
            sourceId: 'ORD-702-2',
            idempotencyKey: 'wallet:consume:702:2',
        );
        $account = $accountRepository->findByUserAndFranchisee(702, 802);

        $this->assertSame('20.00', $first['debit_plan']->principalAmount);
        $this->assertSame('10.00', $first['debit_plan']->giftAmount);
        $this->assertSame('30.00', $second['debit_plan']->principalAmount);
        $this->assertSame('15.00', $second['debit_plan']->giftAmount);
        $this->assertNotNull($account);
        $this->assertSame('50.00', $account?->principalBalance);
        $this->assertSame('25.00', $account?->giftBalance);
        $this->assertSame('B15_PRINCIPAL_GIFT_PROPORTIONAL_DEBIT', $second['debit_plan']->ruleCode);
    }

    public function test_refund_top_up_restores_wallet_split_from_original_debit(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();
        $service = new MemberWalletLedgerService(
            new WalletTransactionService($accountRepository, $transactionRepository),
            new MemberWalletAccountService($accountRepository),
            new AccountLedgerProjector(),
        );

        $service->postRecharge(
            userId: 703,
            franchiseeId: 803,
            principalAmount: '100.00',
            giftAmount: '50.00',
            sourceModule: 'seed',
            sourceType: 'opening_recharge',
            sourceId: 'OPEN-703',
            idempotencyKey: 'wallet:seed:703',
        );

        $consume = $service->consume(
            userId: 703,
            franchiseeId: 803,
            amount: '30.00',
            sourceModule: 'order_center',
            sourceType: 'balance_pay',
            sourceId: 'ORD-703-1',
            idempotencyKey: 'wallet:consume:703:1',
        );
        $refund = $service->refundFromDebit(
            debitTransaction: $consume['transaction'],
            sourceModule: 'refund_center',
            sourceType: 'refund_to_balance',
            sourceId: 'RFD-703-1',
            idempotencyKey: 'wallet:refund:703:1',
        );
        $account = $accountRepository->findByUserAndFranchisee(703, 803);

        $this->assertSame('20.00', $refund['transaction']->principalAmount);
        $this->assertSame('10.00', $refund['transaction']->giftAmount);
        $this->assertNotNull($account);
        $this->assertSame('100.00', $account?->principalBalance);
        $this->assertSame('50.00', $account?->giftBalance);
        $this->assertSame('refund', $refund['ledger']->businessType);
    }

    public function test_duplicate_post_attempts_are_idempotent_for_concurrent_retries(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();
        $service = new MemberWalletLedgerService(
            new WalletTransactionService($accountRepository, $transactionRepository),
            new MemberWalletAccountService($accountRepository),
            new AccountLedgerProjector(),
        );

        $service->postRecharge(
            userId: 704,
            franchiseeId: 804,
            principalAmount: '20.00',
            giftAmount: '10.00',
            sourceModule: 'seed',
            sourceType: 'opening_recharge',
            sourceId: 'OPEN-704',
            idempotencyKey: 'wallet:seed:704',
        );

        $first = $service->consume(
            userId: 704,
            franchiseeId: 804,
            amount: '15.00',
            sourceModule: 'order_center',
            sourceType: 'balance_pay',
            sourceId: 'ORD-704-1',
            idempotencyKey: 'wallet:consume:704:1',
        );
        $second = $service->consume(
            userId: 704,
            franchiseeId: 804,
            amount: '15.00',
            sourceModule: 'order_center',
            sourceType: 'balance_pay',
            sourceId: 'ORD-704-1',
            idempotencyKey: 'wallet:consume:704:1',
        );

        $this->assertSame($first['transaction']->id, $second['transaction']->id);
        $this->assertSame($first['ledger']->ledgerEntryNo, $second['ledger']->ledgerEntryNo);
        $this->assertCount(2, $transactionRepository->all());
    }
}
