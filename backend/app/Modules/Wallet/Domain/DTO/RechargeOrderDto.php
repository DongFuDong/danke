<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\DTO;

use App\Modules\Wallet\Domain\Enums\RechargeOrderStatus;
use DateTimeImmutable;

final readonly class RechargeOrderDto
{
    public function __construct(
        public ?int $id,
        public string $rechargeOrderNo,
        public int $userId,
        public int $franchiseeId,
        public int $storeId,
        public string $payAmount,
        public string $giftAmount,
        public string $creditedTotalAmount,
        public string $payableAmount,
        public RechargeOrderStatus $status = RechargeOrderStatus::WAIT_PAY,
        public ?int $rechargePlanId = null,
        public ?string $paymentOrderNo = null,
        public ?string $paymentTransactionNo = null,
        public ?string $outTradeNo = null,
        public ?DateTimeImmutable $paidAt = null,
        public ?int $walletTransactionId = null,
        public bool $firstRechargeApplied = false,
        public ?int $legacyOrderRechargeId = null,
    ) {
    }
}
