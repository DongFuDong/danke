<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Domain\Contracts\WalletAccountRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\MemberWalletDebitPlanDto;
use App\Modules\Wallet\Domain\DTO\WalletAccountDto;
use InvalidArgumentException;

class MemberWalletAccountService
{
    public function __construct(
        private readonly WalletAccountRepositoryInterface $walletAccountRepository,
    ) {
    }

    public function getOrCreateAccount(int $userId, int $franchiseeId): WalletAccountDto
    {
        $existing = $this->walletAccountRepository->findByUserAndFranchisee($userId, $franchiseeId);

        if ($existing !== null) {
            return $existing;
        }

        return $this->walletAccountRepository->create(
            new WalletAccountDto(
                id: null,
                userId: $userId,
                franchiseeId: $franchiseeId,
            )
        );
    }

    public function findAccount(int $userId, int $franchiseeId): ?WalletAccountDto
    {
        return $this->walletAccountRepository->findByUserAndFranchisee($userId, $franchiseeId);
    }

    public function planProportionalDebit(int $userId, int $franchiseeId, string $amount): MemberWalletDebitPlanDto
    {
        return $this->splitDebitAgainstSnapshot(
            $this->getOrCreateAccount($userId, $franchiseeId),
            $amount,
        );
    }

    public function planRefundFromTransaction(string $principalAmount, string $giftAmount): MemberWalletDebitPlanDto
    {
        $principalCents = $this->toCents($principalAmount);
        $giftCents = $this->toCents($giftAmount);

        return new MemberWalletDebitPlanDto(
            principalAmount: $this->formatAmount($principalCents),
            giftAmount: $this->formatAmount($giftCents),
            totalAmount: $this->formatAmount($principalCents + $giftCents),
        );
    }

    private function splitDebitAgainstSnapshot(WalletAccountDto $account, string $amount): MemberWalletDebitPlanDto
    {
        $principal = $this->toCents($account->principalBalance);
        $gift = $this->toCents($account->giftBalance);
        $total = $principal + $gift;
        $debit = $this->toCents($amount);

        if ($debit <= 0) {
            throw new InvalidArgumentException('Debit amount must be greater than zero.');
        }

        if ($debit > $total) {
            throw new InvalidArgumentException('Insufficient wallet balance for proportional debit.');
        }

        if ($principal === 0) {
            return new MemberWalletDebitPlanDto(
                principalAmount: '0.00',
                giftAmount: $this->formatAmount($debit),
                totalAmount: $this->formatAmount($debit),
            );
        }

        if ($gift === 0) {
            return new MemberWalletDebitPlanDto(
                principalAmount: $this->formatAmount($debit),
                giftAmount: '0.00',
                totalAmount: $this->formatAmount($debit),
            );
        }

        // B15 invariant: principal/gift balances keep proportional debit behavior.
        $principalShare = (int) round(($debit * $principal) / $total);
        $principalShare = min($principalShare, $principal);
        $giftShare = $debit - $principalShare;

        if ($giftShare > $gift) {
            $giftShare = $gift;
            $principalShare = $debit - $giftShare;
        }

        if ($principalShare > $principal) {
            $principalShare = $principal;
            $giftShare = $debit - $principalShare;
        }

        return new MemberWalletDebitPlanDto(
            principalAmount: $this->formatAmount($principalShare),
            giftAmount: $this->formatAmount($giftShare),
            totalAmount: $this->formatAmount($debit),
        );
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
