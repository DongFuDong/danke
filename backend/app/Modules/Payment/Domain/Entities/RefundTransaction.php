<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Entities;

use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class RefundTransaction
{
    /**
     * @param array<string, mixed>|null $rawRequest
     * @param array<string, mixed>|null $rawResponse
     */
    public function __construct(
        public ?int $id,
        public string $refundTransactionNo,
        public string $refundNo,
        public ?string $paymentOrderNo,
        public ?string $businessType,
        public ?string $businessNo,
        public string $channelCode,
        public string $status,
        public Money $requestedAmount,
        public Money $confirmedAmount,
        public Money $summaryAmount,
        public ?string $paymentTransactionNo = null,
        public ?string $orderNo = null,
        public ?string $renewalNo = null,
        public ?string $transactionNo = null,
        public ?string $outTradeNo = null,
        public ?string $channelRefundNo = null,
        public ?string $reason = null,
        public ?string $idempotencyKey = null,
        public ?array $rawRequest = null,
        public ?array $rawResponse = null,
        public ?DateTimeImmutable $refundedAt = null,
        public ?DateTimeImmutable $reconciledAt = null,
    ) {
    }
}
