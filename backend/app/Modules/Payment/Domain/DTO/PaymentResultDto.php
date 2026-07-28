<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\DTO;

final readonly class PaymentResultDto
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_SUCCEEDED = 'SUCCEEDED';
    public const STATUS_FAILED = 'FAILED';
    public const STATUS_PLACEHOLDER = 'PLACEHOLDER';

    /**
     * @param array<string, mixed> $rawPayload
     */
    public function __construct(
        public bool $successful,
        public string $status,
        public string $channelCode,
        public ?string $paymentOrderNo = null,
        public ?string $transactionNo = null,
        public ?string $outTradeNo = null,
        public ?string $channelTradeNo = null,
        public ?string $amount = null,
        public ?string $message = null,
        public array $rawPayload = [],
    ) {
    }
}
