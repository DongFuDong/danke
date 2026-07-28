<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

use DateTimeImmutable;

final readonly class AccountLedgerEntryDto
{
    /**
     * @param list<string> $caliberKeys
     */
    public function __construct(
        public string $ledgerEntryNo,
        public string $projectionKey,
        public string $ledgerSide,
        public string $walletType,
        public string $businessType,
        public string $direction,
        public string $amount,
        public ?int $userId,
        public ?int $franchiseeId,
        public ?int $walletAccountId,
        public string $principalAmount,
        public string $giftAmount,
        public string $sourceModule,
        public string $sourceType,
        public string $sourceId,
        public string $truthTable,
        public bool $isProjectionOnly,
        public array $caliberKeys,
        public DateTimeImmutable $occurredAt,
        public string $projectorVersion = 'c44_v1',
        public string $remark = '',
    ) {
    }
}
