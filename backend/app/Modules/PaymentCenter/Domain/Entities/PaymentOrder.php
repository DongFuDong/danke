<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Entities;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentStateException;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class PaymentOrder
{
    /**
     * @param list<PaymentChannel> $allowedChannels
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?int $id,
        public string $paymentOrderNo,
        public string $businessNo,
        public PaymentScene $scene,
        public PaymentStatus $status,
        public Money $requestedAmount,
        public Money $paidAmount,
        public ?string $paymentGroupNo = null,
        public array $allowedChannels = [],
        public ?PaymentChannel $paidChannel = null,
        public ?string $transactionNo = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $paidAt = null,
        public ?DateTimeImmutable $updatedAt = null,
        public ?array $metadata = null,
    ) {
    }

    public function markPaid(Money $paidAmount, PaymentChannel $channel, ?string $transactionNo = null): self
    {
        $this->assertCanTransition(PaymentStatus::PAID);

        return new self(
            id: $this->id,
            paymentOrderNo: $this->paymentOrderNo,
            businessNo: $this->businessNo,
            scene: $this->scene,
            status: PaymentStatus::PAID,
            requestedAmount: $this->requestedAmount,
            paidAmount: $paidAmount,
            paymentGroupNo: $this->paymentGroupNo,
            allowedChannels: $this->allowedChannels,
            paidChannel: $channel,
            transactionNo: $transactionNo ?? $this->transactionNo,
            createdAt: $this->createdAt,
            paidAt: new DateTimeImmutable(),
            updatedAt: new DateTimeImmutable(),
            metadata: $this->metadata,
        );
    }

    public function markRefunding(): self
    {
        $this->assertCanTransition(PaymentStatus::REFUNDING);

        return new self(
            id: $this->id,
            paymentOrderNo: $this->paymentOrderNo,
            businessNo: $this->businessNo,
            scene: $this->scene,
            status: PaymentStatus::REFUNDING,
            requestedAmount: $this->requestedAmount,
            paidAmount: $this->paidAmount,
            paymentGroupNo: $this->paymentGroupNo,
            allowedChannels: $this->allowedChannels,
            paidChannel: $this->paidChannel,
            transactionNo: $this->transactionNo,
            createdAt: $this->createdAt,
            paidAt: $this->paidAt,
            updatedAt: new DateTimeImmutable(),
            metadata: $this->metadata,
        );
    }

    private function assertCanTransition(PaymentStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw new PaymentStateException(sprintf(
                'Payment order status "%s" cannot transition to "%s".',
                $this->status->value,
                $target->value,
            ));
        }
    }
}
