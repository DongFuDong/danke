<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

use DateTimeImmutable;

final readonly class UnifiedLedgerQueryDto
{
    /**
     * @param list<string> $businessTypes
     */
    public function __construct(
        public ?string $ledgerSide = null,
        public ?int $userId = null,
        public ?int $franchiseeId = null,
        public ?string $walletType = null,
        public ?string $businessType = null,
        public array $businessTypes = [],
        public ?string $direction = null,
        public ?string $sourceModule = null,
        public ?string $sourceType = null,
        public ?string $sourceId = null,
        public ?string $truthTable = null,
        public ?string $caliberKey = null,
        public ?string $keyword = null,
        public ?string $minAmount = null,
        public ?string $maxAmount = null,
        public ?DateTimeImmutable $occurredFrom = null,
        public ?DateTimeImmutable $occurredTo = null,
        public int $page = 1,
        public int $perPage = 50,
    ) {
    }
}
