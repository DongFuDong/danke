<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Application\Projectors\AccountLedgerProjector;
use App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto;
use App\Modules\Wallet\Domain\DTO\MemberWalletDebitPlanDto;
use App\Modules\Wallet\Domain\DTO\WalletTransactionDto;
use App\Modules\Wallet\Domain\DTO\WalletTransactionRequestDto;
use App\Modules\Wallet\Domain\Enums\WalletTransactionType;

class MemberWalletLedgerService
{
    public function __construct(
        private readonly WalletTransactionService $walletTransactionService,
        private readonly MemberWalletAccountService $memberWalletAccountService,
        private readonly AccountLedgerProjector $accountLedgerProjector,
    ) {
    }

    /**
     * @return array{transaction: WalletTransactionDto, ledger: AccountLedgerEntryDto}
     */
    public function postRecharge(
        int $userId,
        int $franchiseeId,
        string $principalAmount,
        string $giftAmount,
        string $sourceModule,
        string $sourceType,
        string $sourceId,
        string $idempotencyKey,
        ?int $storeId = null,
    ): array {
        return $this->post(
            transactionType: WalletTransactionType::RECHARGE,
            userId: $userId,
            franchiseeId: $franchiseeId,
            principalAmount: $principalAmount,
            giftAmount: $giftAmount,
            sourceModule: $sourceModule,
            sourceType: $sourceType,
            sourceId: $sourceId,
            idempotencyKey: $idempotencyKey,
            storeId: $storeId,
        );
    }

    /**
     * @return array{transaction: WalletTransactionDto, ledger: AccountLedgerEntryDto, debit_plan: MemberWalletDebitPlanDto}
     */
    public function consume(
        int $userId,
        int $franchiseeId,
        string $amount,
        string $sourceModule,
        string $sourceType,
        string $sourceId,
        string $idempotencyKey,
        ?int $storeId = null,
    ): array {
        $plan = $this->memberWalletAccountService->planProportionalDebit($userId, $franchiseeId, $amount);
        $result = $this->post(
            transactionType: WalletTransactionType::CONSUME,
            userId: $userId,
            franchiseeId: $franchiseeId,
            principalAmount: $plan->principalAmount,
            giftAmount: $plan->giftAmount,
            sourceModule: $sourceModule,
            sourceType: $sourceType,
            sourceId: $sourceId,
            idempotencyKey: $idempotencyKey,
            storeId: $storeId,
        );

        return $result + ['debit_plan' => $plan];
    }

    /**
     * @return array{transaction: WalletTransactionDto, ledger: AccountLedgerEntryDto}
     */
    public function refundFromDebit(
        WalletTransactionDto $debitTransaction,
        string $sourceModule,
        string $sourceType,
        string $sourceId,
        string $idempotencyKey,
    ): array {
        $plan = $this->memberWalletAccountService->planRefundFromTransaction(
            principalAmount: $debitTransaction->principalAmount,
            giftAmount: $debitTransaction->giftAmount,
        );

        return $this->post(
            transactionType: WalletTransactionType::REFUND,
            userId: $debitTransaction->userId,
            franchiseeId: $debitTransaction->franchiseeId,
            principalAmount: $plan->principalAmount,
            giftAmount: $plan->giftAmount,
            sourceModule: $sourceModule,
            sourceType: $sourceType,
            sourceId: $sourceId,
            idempotencyKey: $idempotencyKey,
            storeId: $debitTransaction->storeId,
            relatedTransactionId: $debitTransaction->id,
        );
    }

    /**
     * @return array{transaction: WalletTransactionDto, ledger: AccountLedgerEntryDto}
     */
    private function post(
        WalletTransactionType $transactionType,
        int $userId,
        int $franchiseeId,
        string $principalAmount,
        string $giftAmount,
        string $sourceModule,
        string $sourceType,
        string $sourceId,
        string $idempotencyKey,
        ?int $storeId = null,
        ?int $relatedTransactionId = null,
    ): array {
        $transaction = $this->walletTransactionService->record(
            new WalletTransactionRequestDto(
                transactionNo: $this->transactionNo($transactionType->value, $idempotencyKey, $sourceId),
                userId: $userId,
                franchiseeId: $franchiseeId,
                transactionType: $transactionType,
                principalAmount: $principalAmount,
                giftAmount: $giftAmount,
                storeId: $storeId,
                sourceModule: $sourceModule,
                sourceType: $sourceType,
                sourceId: $sourceId,
                idempotencyKey: $idempotencyKey,
                relatedTransactionId: $relatedTransactionId,
            )
        );

        return [
            'transaction' => $transaction,
            'ledger' => $this->accountLedgerProjector->projectMemberTransaction($transaction),
        ];
    }

    private function transactionNo(string $prefix, string $idempotencyKey, string $sourceId): string
    {
        $seed = $idempotencyKey !== '' ? $idempotencyKey : ($sourceId !== '' ? $sourceId : uniqid($prefix, true));

        return sprintf('MW-%s-%s', strtoupper(substr($prefix, 0, 3)), strtoupper(substr(sha1($seed), 0, 12)));
    }
}
