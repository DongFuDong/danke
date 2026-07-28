<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\DTO;

final readonly class ThirdPartyCouponQueryRequestDto
{
    public function __construct(
        public string $channelType,
        public string $requestNo,
        public string $voucherCode,
        public int $userId,
        public int $storeId,
        public ?string $verifyId = null,
    ) {
    }
}
