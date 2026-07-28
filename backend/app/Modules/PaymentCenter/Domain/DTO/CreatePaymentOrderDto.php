<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Shared\ValueObjects\Money;

final readonly class CreatePaymentOrderDto
{
    /**
     * @param list<PaymentChannel> $allowedChannels
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $paymentOrderNo,
        public string $businessNo,
        public PaymentScene $scene,
        public Money $amount,
        public ?string $paymentGroupNo = null,
        public array $allowedChannels = [],
        public ?string $subject = null,
        public ?string $description = null,
        public ?string $payerId = null,
        public array $metadata = [],
    ) {
    }
}
