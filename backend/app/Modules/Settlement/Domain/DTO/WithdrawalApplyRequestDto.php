<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\DTO;

final readonly class WithdrawalApplyRequestDto
{
    public function __construct(
        public string $requestNo,
        public int $franchiseeId,
        public string $walletType,
        public string $amount,
        public string $feeAmount,
        public string $channelAccountId,
        public string $idempotencyKey,
        public ?string $remark = null,
    ) {
    }
}
