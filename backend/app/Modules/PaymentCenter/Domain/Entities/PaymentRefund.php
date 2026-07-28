<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Entities;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentStateException;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class PaymentRefund
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?int $id,
        public string $paymentRefundNo,
        public string $paymentOrderNo,
        public string $businessNo,
        public PaymentScene $scene,
        public PaymentStatus $status,
        public Money $amount,
        public ?PaymentChannel $channel = null,
        public ?string $reason = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $refundedAt = null,
        public ?array $metadata = null,
    ) {
        if (! $this->scene->isRefundScene()) {
            throw new PaymentStateException('PaymentRefund must use a refund scene.');
        }
    }

    public function markRefunded(): self
    {
        if (! $this->status->canTransitionTo(PaymentStatus::REFUNDED)) {
            throw new PaymentStateException(sprintf(
                'Payment refund status "%s" cannot transition to refunded.',
                $this->status->value,
            ));
        }

        return new self(
            id: $this->id,
            paymentRefundNo: $this->paymentRefundNo,
            paymentOrderNo: $this->paymentOrderNo,
            businessNo: $this->businessNo,
            scene: $this->scene,
            status: PaymentStatus::REFUNDED,
            amount: $this->amount,
            channel: $this->channel,
            reason: $this->reason,
            createdAt: $this->createdAt,
            refundedAt: new DateTimeImmutable(),
            metadata: $this->metadata,
        );
    }
}
