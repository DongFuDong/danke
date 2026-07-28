<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\DTO;

final readonly class SettlementReconcileDiffDto
{
    public function __construct(
        public int $franchiseeId,
        public string $walletType,
        public string $systemBalance,
        public string $channelBalance,
        public string $differenceAmount,
        public bool $needsAlert,
        public string $message,
    ) {
    }
}
