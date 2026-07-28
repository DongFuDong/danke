<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Shared\ValueObjects\Money;

final readonly class WriteOffLineDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $businessNo,
        public PaymentScene $scene,
        public PaymentChannel $channel,
        public ?string $assetCode = null,
        public ?string $voucherCode = null,
        public ?Money $amount = null,
        public array $metadata = [],
    ) {
    }
}
