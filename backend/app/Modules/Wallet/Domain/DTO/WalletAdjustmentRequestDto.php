<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

use DateTimeImmutable;

final readonly class WalletAdjustmentRequestDto
{
    public function __construct(
        public string $adjustmentNo,
        public int $franchiseeId,
        public string $walletType,
        public string $adjustmentType,
        public string $amount,
        public string $reason,
        public string $sourceModule = 'merchant',
        public string $sourceType = 'wallet_adjustment',
        public string $sourceId = '',
        public string $idempotencyKey = '',
        public ?int $applicantId = null,
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
