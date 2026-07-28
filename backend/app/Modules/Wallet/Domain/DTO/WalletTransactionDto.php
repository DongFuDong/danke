<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

use App\Modules\Wallet\Domain\Enums\WalletTransactionDirection;
use App\Modules\Wallet\Domain\Enums\WalletTransactionType;
use DateTimeImmutable;

final readonly class WalletTransactionDto
{
    public function __construct(
        public ?int $id,
        public string $transactionNo,
        public int $walletAccountId,
        public int $userId,
        public int $franchiseeId,
        public ?int $storeId,
        public WalletTransactionDirection $direction,
        public WalletTransactionType $transactionType,
        public string $principalAmount,
        public string $giftAmount,
        public string $totalAmount,
        public string $beforePrincipalBalance,
        public string $beforeGiftBalance,
        public string $beforeTotalBalance,
        public string $afterPrincipalBalance,
        public string $afterGiftBalance,
        public string $afterTotalBalance,
        public string $sourceModule,
        public string $sourceType,
        public string $sourceId,
        public string $idempotencyKey,
        public ?int $relatedTransactionId = null,
        public string $operatorType = 'system',
        public ?int $operatorId = null,
        public string $remark = '',
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
