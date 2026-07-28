<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\DTO;

final readonly class ThirdPartyCouponRequestDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $channelType,
        public string $requestNo,
        public string $voucherCode,
        public int $userId,
        public int $storeId,
        public ?string $verifyId = null,
        public ?string $amount = null,
        public ?string $authCode = null,
        public array $metadata = [],
    ) {
    }
}
