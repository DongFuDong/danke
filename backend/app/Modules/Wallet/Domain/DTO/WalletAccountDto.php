<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

use App\Modules\Wallet\Domain\Enums\WalletAccountStatus;

final readonly class WalletAccountDto
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public int $franchiseeId,
        public string $principalBalance = '0.00',
        public string $giftBalance = '0.00',
        public string $totalBalance = '0.00',
        public string $frozenPrincipalBalance = '0.00',
        public string $frozenGiftBalance = '0.00',
        public string $totalRechargedAmount = '0.00',
        public string $totalGiftAmount = '0.00',
        public string $totalConsumedAmount = '0.00',
        public string $totalRefundedAmount = '0.00',
        public int $rechargeCount = 0,
        public WalletAccountStatus $status = WalletAccountStatus::ACTIVE,
        public ?int $legacyBalanceId = null,
    ) {
    }
}
