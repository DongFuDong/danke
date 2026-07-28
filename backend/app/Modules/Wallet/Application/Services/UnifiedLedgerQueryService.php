<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto;
use App\Modules\Wallet\Domain\DTO\UnifiedLedgerQueryDto;
use App\Modules\Wallet\Domain\ValueObjects\FinancialArrivalCaliber;
use App\Modules\Wallet\Domain\ValueObjects\LedgerStatisticCaliberInterface;
use App\Modules\Wallet\Domain\ValueObjects\OperatingFlowCaliber;
use App\Modules\Wallet\Domain\ValueObjects\WalletBalanceCaliber;

class UnifiedLedgerQueryService
{
    /**
     * @return array<string, LedgerStatisticCaliberInterface>
     */
    public function statisticsCalibers(): array
    {
        return [
            'wallet_balance' => new WalletBalanceCaliber(),
            'operating_flow' => new OperatingFlowCaliber(),
            'financial_arrival' => new FinancialArrivalCaliber(),
        ];
    }

    /**
     * @param list<AccountLedgerEntryDto> $entries
     * @return array{items: list<AccountLedgerEntryDto>, total: int, aggregates: array<string, mixed>}
     */
    public function search(array $entries, UnifiedLedgerQueryDto $query): array
    {
        $filtered = array_values(array_filter(
            $entries,
            fn (AccountLedgerEntryDto $entry): bool => $this->matches($entry, $query),
        ));

        usort(
            $filtered,
            fn (AccountLedgerEntryDto $left, AccountLedgerEntryDto $right): int
                => $right->occurredAt <=> $left->occurredAt,
        );

        $offset = max(0, ($query->page - 1) * $query->perPage);
        $paged = array_slice($filtered, $offset, $query->perPage);

        return [
            'items' => $paged,
            'total' => count($filtered),
            'aggregates' => [
                'amount_total' => $this->sumAmount($filtered),
                'ledger_sides' => array_values(array_unique(array_map(
                    static fn (AccountLedgerEntryDto $entry): string => $entry->ledgerSide,
                    $filtered,
                ))),
            ],
        ];
    }

    private function matches(AccountLedgerEntryDto $entry, UnifiedLedgerQueryDto $query): bool
    {
        if ($query->ledgerSide !== null && $entry->ledgerSide !== $query->ledgerSide) {
            return false;
        }

        if ($query->userId !== null && $entry->userId !== $query->userId) {
            return false;
        }

        if ($query->franchiseeId !== null && $entry->franchiseeId !== $query->franchiseeId) {
            return false;
        }

        if ($query->walletType !== null && $entry->walletType !== $query->walletType) {
            return false;
        }

        if ($query->businessType !== null && $entry->businessType !== $query->businessType) {
            return false;
        }

        if ($query->businessTypes !== [] && ! in_array($entry->businessType, $query->businessTypes, true)) {
            return false;
        }

        if ($query->direction !== null && $entry->direction !== $query->direction) {
            return false;
        }

        if ($query->sourceModule !== null && $entry->sourceModule !== $query->sourceModule) {
            return false;
        }

        if ($query->sourceType !== null && $entry->sourceType !== $query->sourceType) {
            return false;
        }

        if ($query->sourceId !== null && $entry->sourceId !== $query->sourceId) {
            return false;
        }

        if ($query->truthTable !== null && $entry->truthTable !== $query->truthTable) {
            return false;
        }

        if ($query->caliberKey !== null && ! $this->matchesCaliber($entry, $query->caliberKey)) {
            return false;
        }

        if ($query->keyword !== null && ! $this->matchesKeyword($entry, $query->keyword)) {
            return false;
        }

        if ($query->minAmount !== null && $this->toCents($entry->amount) < $this->toCents($query->minAmount)) {
            return false;
        }

        if ($query->maxAmount !== null && $this->toCents($entry->amount) > $this->toCents($query->maxAmount)) {
            return false;
        }

        if ($query->occurredFrom !== null && $entry->occurredAt < $query->occurredFrom) {
            return false;
        }

        if ($query->occurredTo !== null && $entry->occurredAt > $query->occurredTo) {
            return false;
        }

        return true;
    }

    private function matchesCaliber(AccountLedgerEntryDto $entry, string $caliberKey): bool
    {
        $caliber = $this->statisticsCalibers()[$caliberKey] ?? null;

        return $caliber?->supports($entry) ?? false;
    }

    private function matchesKeyword(AccountLedgerEntryDto $entry, string $keyword): bool
    {
        $needle = mb_strtolower(trim($keyword));

        if ($needle === '') {
            return true;
        }

        $haystacks = [
            $entry->ledgerEntryNo,
            $entry->sourceModule,
            $entry->sourceType,
            $entry->sourceId,
            $entry->businessType,
            $entry->remark,
        ];

        foreach ($haystacks as $haystack) {
            if (mb_strpos(mb_strtolower($haystack), $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<AccountLedgerEntryDto> $entries
     */
    private function sumAmount(array $entries): string
    {
        $total = 0;

        foreach ($entries as $entry) {
            $total += $this->toCents($entry->amount);
        }

        return number_format($total / 100, 2, '.', '');
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
