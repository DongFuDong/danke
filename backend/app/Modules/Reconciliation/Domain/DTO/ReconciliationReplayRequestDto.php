<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Domain\DTO;

final readonly class ReconciliationReplayRequestDto
{
    public function __construct(
        public string $replayType = 'missing_local_fact',
        public ?string $channelTradeNo = null,
        public ?string $paymentOrderNo = null,
        public ?string $refundTransactionNo = null,
        public bool $manual = true,
    ) {
    }
}
