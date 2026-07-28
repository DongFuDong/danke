<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Entities;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use DateTimeImmutable;

final readonly class PaymentCallbackLog
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed>|null $parsedPayload
     * @param array<string, mixed>|null $processingResult
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?int $id,
        public string $callbackNo,
        public PaymentChannel $channel,
        public array $payload,
        public bool $signatureVerified,
        public DateTimeImmutable $receivedAt,
        public ?string $paymentOrderNo = null,
        public ?string $businessNo = null,
        public ?PaymentScene $scene = null,
        public ?string $paymentGroupNo = null,
        public ?string $outTradeNo = null,
        public ?string $outRefundNo = null,
        public ?string $channelTradeNo = null,
        public ?string $channelRefundNo = null,
        public ?string $callbackType = null,
        public ?string $processStage = null,
        public int $retryCount = 0,
        public bool $needsReconcile = false,
        public bool $needsManualAction = false,
        public ?string $compensationStatus = null,
        public ?array $parsedPayload = null,
        public ?array $processingResult = null,
        public ?DateTimeImmutable $processedAt = null,
        public ?array $metadata = null,
    ) {
    }
}
