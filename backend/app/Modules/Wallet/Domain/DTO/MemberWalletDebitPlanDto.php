<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

final readonly class MemberWalletDebitPlanDto
{
    public function __construct(
        public string $principalAmount,
        public string $giftAmount,
        public string $totalAmount,
        public string $ruleCode = 'B15_PRINCIPAL_GIFT_PROPORTIONAL_DEBIT',
        public string $ruleDescription = 'Principal and gift balances continue to be debited proportionally.',
    ) {
    }
}
