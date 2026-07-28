<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Entities;

use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class PaymentTransaction
{
    /**
     * @param array<string, mixed>|null $rawRequest
     * @param array<string, mixed>|null $rawResponse
     */
    public function __construct(
        public ?int $id,
        public string $paymentTransactionNo,
        public string $paymentOrderNo,
        public ?string $businessType,
        public ?string $businessNo,
        public ?string $orderNo,
        public ?string $renewalNo,
        public string $channelCode,
        public string $status,
        public Money $requestedAmount,
        public Money $confirmedAmount,
        public Money $summaryAmount,
        public ?string $transactionNo = null,
        public ?string $outTradeNo = null,
        public ?string $channelTradeNo = null,
        public ?string $payScene = null,
        public ?string $payerId = null,
        public ?string $idempotencyKey = null,
        public ?array $rawRequest = null,
        public ?array $rawResponse = null,
        public ?DateTimeImmutable $paidAt = null,
        public ?DateTimeImmutable $reconciledAt = null,
    ) {
    }
}
