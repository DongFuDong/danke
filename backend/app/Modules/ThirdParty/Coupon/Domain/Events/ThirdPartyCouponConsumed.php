<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\Events;

final readonly class ThirdPartyCouponConsumed
{
    /**
     * @param array<string, mixed> $rawPayload
     */
    public function __construct(
        public string $channelType,
        public string $voucherCode,
        public ?string $verifyId,
        public int $userId,
        public int $storeId,
        public string $sourceRequestNo,
        public ?string $amount = null,
        public ?string $title = null,
        public array $rawPayload = [],
    ) {
    }
}
