<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\DTO;

final readonly class PaymentRequestDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $paymentOrderNo,
        public string $transactionNo,
        public string $outTradeNo,
        public string $amount,
        public string $currency = 'CNY',
        public ?string $subject = null,
        public ?string $description = null,
        public ?string $callbackUrl = null,
        public ?string $payerId = null,
        public ?string $scene = null,
        public array $metadata = [],
    ) {
    }
}
