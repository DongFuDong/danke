<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Entities;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentStateException;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class PaymentTransaction
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?int $id,
        public string $paymentTransactionNo,
        public string $paymentOrderNo,
        public string $businessNo,
        public PaymentScene $scene,
        public PaymentChannel $channel,
        public PaymentStatus $status,
        public Money $requestedAmount,
        public Money $paidAmount,
        public ?string $transactionNo = null,
        public ?string $channelTradeNo = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $paidAt = null,
        public ?array $metadata = null,
    ) {
        if ($this->channel->isVoucherChannel()) {
            throw new PaymentStateException(
                'Third-party voucher channels must not be written into payment_transactions.channel.'
            );
        }
    }
}
