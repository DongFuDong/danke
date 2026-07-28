<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Domain\Contracts\WalletAccountRepositoryInterface;
use App\Modules\Wallet\Domain\Contracts\WalletTransactionRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\WalletAccountDto;
use App\Modules\Wallet\Domain\DTO\WalletTransactionDto;
use App\Modules\Wallet\Domain\DTO\WalletTransactionRequestDto;
use App\Modules\Wallet\Domain\Enums\WalletTransactionDirection;
use App\Modules\Wallet\Domain\Enums\WalletTransactionType;
use InvalidArgumentException;

class WalletTransactionService
{
    public function __construct(
        private readonly WalletAccountRepositoryInterface $walletAccountRepository,
        private readonly WalletTransactionRepositoryInterface $walletTransactionRepository,
    ) {
    }

    public function record(WalletTransactionRequestDto $request): WalletTransactionDto
    {
        $existing = $this->walletTransactionRepository->findByIdempotencyKey(
            $request->idempotencyKey,
        );

        if ($existing !== null) {
            return $existing;
        }

        $account = $this->walletAccountRepository->findByUserAndFranchisee(
            $request->userId,
            $request->franchiseeId,
        ) ?? $this->walletAccountRepository->create(
            new WalletAccountDto(
                id: null,
                userId: $request->userId,
                franchiseeId: $request->franchiseeId,
            )
        );

        $beforePrincipal = $account->principalBalance;
        $beforeGift = $account->giftBalance;
        $beforeTotal = $account->totalBalance;

        [$afterPrincipal, $afterGift] = $this->applyBalances(
            account: $account,
            transactionType: $request->transactionType,
            principalAmount: $request->principalAmount,
            giftAmount: $request->giftAmount,
        );

        $afterTotal = $this->formatAmount(
            $this->toCents($afterPrincipal) + $this->toCents($afterGift)
        );

        $transaction = $this->walletTransactionRepository->create(
            new WalletTransactionDto(
                id: null,
                transactionNo: $request->transactionNo,
                walletAccountId: $account->id ?? 0,
                userId: $account->userId,
                franchiseeId: $account->franchiseeId,
                storeId: $request->storeId,
                direction: $request->transactionType->direction(),
                transactionType: $request->transactionType,
                principalAmount: $request->principalAmount,
                giftAmount: $request->giftAmount,
                totalAmount: $this->formatAmount(
                    $this->toCents($request->principalAmount) + $this->toCents($request->giftAmount)
                ),
                beforePrincipalBalance: $beforePrincipal,
                beforeGiftBalance: $beforeGift,
                beforeTotalBalance: $beforeTotal,
                afterPrincipalBalance: $afterPrincipal,
                afterGiftBalance: $afterGift,
                afterTotalBalance: $afterTotal,
                sourceModule: $request->sourceModule,
                sourceType: $request->sourceType,
                sourceId: $request->sourceId,
                idempotencyKey: $request->idempotencyKey,
                relatedTransactionId: $request->relatedTransactionId,
                operatorType: $request->operatorType,
                operatorId: $request->operatorId,
                remark: $request->remark,
                occurredAt: $request->occurredAt,
            )
        );

        $updatedAccount = $this->buildUpdatedAccount(
            account: $account,
            transactionType: $request->transactionType,
            afterPrincipal: $afterPrincipal,
            afterGift: $afterGift,
            afterTotal: $afterTotal,
            principalDelta: $request->principalAmount,
            giftDelta: $request->giftAmount,
        );

        $this->walletAccountRepository->updateSnapshot($updatedAccount);

        return $transaction;
    }

    private function buildUpdatedAccount(
        WalletAccountDto $account,
        WalletTransactionType $transactionType,
        string $afterPrincipal,
        string $afterGift,
        string $afterTotal,
        string $principalDelta,
        string $giftDelta,
    ): WalletAccountDto {
        $rechargedAmount = $this->toCents($account->totalRechargedAmount);
        $giftAmount = $this->toCents($account->totalGiftAmount);
        $consumedAmount = $this->toCents($account->totalConsumedAmount);
        $refundedAmount = $this->toCents($account->totalRefundedAmount);
        $rechargeCount = $account->rechargeCount;

        $principalDeltaCents = $this->toCents($principalDelta);
        $giftDeltaCents = $this->toCents($giftDelta);
        $totalDeltaCents = $principalDeltaCents + $giftDeltaCents;

        switch ($transactionType) {
            case WalletTransactionType::RECHARGE:
                $rechargedAmount += $principalDeltaCents;
                $giftAmount += $giftDeltaCents;
                $rechargeCount++;
                break;
            case WalletTransactionType::CONSUME:
            case WalletTransactionType::MERCHANT_DEBIT:
                $consumedAmount += $totalDeltaCents;
                break;
            case WalletTransactionType::REFUND:
                $refundedAmount += $totalDeltaCents;
                break;
            case WalletTransactionType::MERCHANT_GIFT:
                $giftAmount += $totalDeltaCents;
                break;
        }

        return new WalletAccountDto(
            id: $account->id,
            userId: $account->userId,
            franchiseeId: $account->franchiseeId,
            principalBalance: $afterPrincipal,
            giftBalance: $afterGift,
            totalBalance: $afterTotal,
            frozenPrincipalBalance: $account->frozenPrincipalBalance,
            frozenGiftBalance: $account->frozenGiftBalance,
            totalRechargedAmount: $this->formatAmount($rechargedAmount),
            totalGiftAmount: $this->formatAmount($giftAmount),
            totalConsumedAmount: $this->formatAmount($consumedAmount),
            totalRefundedAmount: $this->formatAmount($refundedAmount),
            rechargeCount: $rechargeCount,
            status: $account->status,
            legacyBalanceId: $account->legacyBalanceId,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function applyBalances(
        WalletAccountDto $account,
        WalletTransactionType $transactionType,
        string $principalAmount,
        string $giftAmount,
    ): array {
        $principal = $this->toCents($account->principalBalance);
        $gift = $this->toCents($account->giftBalance);
        $principalDelta = $this->toCents($principalAmount);
        $giftDelta = $this->toCents($giftAmount);

        if ($transactionType->direction() === WalletTransactionDirection::CREDIT) {
            return [
                $this->formatAmount($principal + $principalDelta),
                $this->formatAmount($gift + $giftDelta),
            ];
        }

        if ($principalDelta > $principal) {
            throw new InvalidArgumentException('Insufficient principal balance for wallet debit.');
        }

        if ($giftDelta > $gift) {
            throw new InvalidArgumentException('Insufficient gift balance for wallet debit.');
        }

        return [
            $this->formatAmount($principal - $principalDelta),
            $this->formatAmount($gift - $giftDelta),
        ];
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
