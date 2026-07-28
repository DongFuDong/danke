<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Application\Services\WalletTransactionService;
use App\Modules\Wallet\Domain\DTO\WalletTransactionRequestDto;
use App\Modules\Wallet\Domain\Enums\WalletTransactionDirection;
use App\Modules\Wallet\Domain\Enums\WalletTransactionType;
use PHPUnit\Framework\TestCase;

class WalletTransactionServiceTest extends TestCase
{
    public function test_record_recharge_updates_wallet_snapshot_and_creates_append_only_transaction(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();

        $service = new WalletTransactionService(
            $accountRepository,
            $transactionRepository,
        );

        $transaction = $service->record(new WalletTransactionRequestDto(
            transactionNo: 'WTX-1001',
            userId: 101,
            franchiseeId: 201,
            transactionType: WalletTransactionType::RECHARGE,
            principalAmount: '100.00',
            giftAmount: '20.00',
            sourceModule: 'payment',
            sourceType: 'recharge_order',
            sourceId: 'RCG-1001',
            idempotencyKey: 'recharge:RCG-1001',
        ));

        $account = $accountRepository->findByUserAndFranchisee(101, 201);

        $this->assertNotNull($account);
        $this->assertSame(WalletTransactionDirection::CREDIT, $transaction->direction);
        $this->assertSame('0.00', $transaction->beforePrincipalBalance);
        $this->assertSame('0.00', $transaction->beforeGiftBalance);
        $this->assertSame('100.00', $transaction->afterPrincipalBalance);
        $this->assertSame('20.00', $transaction->afterGiftBalance);
        $this->assertSame('120.00', $transaction->afterTotalBalance);
        $this->assertSame('100.00', $account?->principalBalance);
        $this->assertSame('20.00', $account?->giftBalance);
        $this->assertSame('120.00', $account?->totalBalance);
        $this->assertSame('100.00', $account?->totalRechargedAmount);
        $this->assertSame('20.00', $account?->totalGiftAmount);
        $this->assertSame(1, $account?->rechargeCount);
        $this->assertCount(1, $transactionRepository->all());
    }

    public function test_record_is_idempotent_and_does_not_change_balance_twice(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();

        $service = new WalletTransactionService(
            $accountRepository,
            $transactionRepository,
        );

        $first = $service->record(new WalletTransactionRequestDto(
            transactionNo: 'WTX-2001',
            userId: 102,
            franchiseeId: 202,
            transactionType: WalletTransactionType::MERCHANT_GIFT,
            principalAmount: '0.00',
            giftAmount: '30.00',
            sourceModule: 'merchant',
            sourceType: 'manual_adjustment',
            sourceId: 'ADJ-2001',
            idempotencyKey: 'adjustment:ADJ-2001',
        ));

        $second = $service->record(new WalletTransactionRequestDto(
            transactionNo: 'WTX-2001-RETRY',
            userId: 102,
            franchiseeId: 202,
            transactionType: WalletTransactionType::MERCHANT_GIFT,
            principalAmount: '0.00',
            giftAmount: '30.00',
            sourceModule: 'merchant',
            sourceType: 'manual_adjustment',
            sourceId: 'ADJ-2001',
            idempotencyKey: 'adjustment:ADJ-2001',
        ));

        $account = $accountRepository->findByUserAndFranchisee(102, 202);

        $this->assertSame($first->id, $second->id);
        $this->assertNotNull($account);
        $this->assertSame('0.00', $account?->principalBalance);
        $this->assertSame('30.00', $account?->giftBalance);
        $this->assertSame('30.00', $account?->totalBalance);
        $this->assertCount(1, $transactionRepository->all());
    }
}
