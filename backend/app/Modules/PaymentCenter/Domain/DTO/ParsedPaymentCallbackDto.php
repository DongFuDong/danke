<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentCallbackType;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class ParsedPaymentCallbackDto
{
    /**
     * @param array<string, mixed> $rawPayload
     * @param array<string, mixed> $parsedPayload
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $callbackNo,
        public PaymentChannel $channel,
        public PaymentCallbackType $callbackType,
        public string $outTradeNo,
        public ?string $outRefundNo,
        public ?string $channelTradeNo,
        public ?string $channelRefundNo,
        public string $paymentOrderNo,
        public string $businessNo,
        public PaymentScene $scene,
        public PaymentStatus $status,
        public Money $requestedAmount,
        public Money $settledAmount,
        public DateTimeImmutable $occurredAt,
        public array $rawPayload,
        public array $parsedPayload,
        public ?string $signature = null,
        public ?string $paymentGroupNo = null,
        public bool $successful = true,
        public array $metadata = [],
    ) {
    }

    public function toPaymentCallbackDto(): PaymentCallbackDto
    {
        return new PaymentCallbackDto(
            callbackNo: $this->callbackNo,
            channel: $this->channel,
            payload: $this->rawPayload,
            receivedAt: $this->occurredAt,
            signature: $this->signature,
            paymentOrderNo: $this->paymentOrderNo,
            businessNo: $this->businessNo,
            scene: $this->scene,
            paymentGroupNo: $this->paymentGroupNo,
            metadata: $this->metadata + [
                'parsed_payload' => $this->parsedPayload,
                'out_trade_no' => $this->outTradeNo,
                'out_refund_no' => $this->outRefundNo,
                'channel_trade_no' => $this->channelTradeNo,
                'channel_refund_no' => $this->channelRefundNo,
                'callback_type' => $this->callbackType->value,
                'status' => $this->status->value,
                'requested_amount' => $this->requestedAmount->toArray(),
                'settled_amount' => $this->settledAmount->toArray(),
            ],
        );
    }
}
