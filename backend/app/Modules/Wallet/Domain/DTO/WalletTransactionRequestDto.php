<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

use App\Modules\Wallet\Domain\Enums\WalletTransactionType;
use DateTimeImmutable;

final readonly class WalletTransactionRequestDto
{
    public function __construct(
        public string $transactionNo,
        public int $userId,
        public int $franchiseeId,
        public WalletTransactionType $transactionType,
        public string $principalAmount = '0.00',
        public string $giftAmount = '0.00',
        public ?int $storeId = null,
        public string $sourceModule = 'wallet',
        public string $sourceType = 'wallet_transaction',
        public string $sourceId = '',
        public string $idempotencyKey = '',
        public ?int $relatedTransactionId = null,
        public string $operatorType = 'system',
        public ?int $operatorId = null,
        public string $remark = '',
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
