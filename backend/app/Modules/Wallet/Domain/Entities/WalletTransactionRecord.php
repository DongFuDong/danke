<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Entities;

use App\Modules\Wallet\Domain\Enums\WalletTransactionDirection;
use App\Modules\Wallet\Domain\Enums\WalletTransactionType;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class WalletTransactionRecord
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
        public Money $principalAmount,
        public Money $giftAmount,
        public Money $totalAmount,
        public Money $summaryAmount,
        public ?string $orderNo = null,
        public ?string $renewalNo = null,
        public ?string $paymentTransactionNo = null,
        public ?string $refundTransactionNo = null,
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
