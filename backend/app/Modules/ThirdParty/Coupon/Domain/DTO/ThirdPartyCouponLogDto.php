<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\DTO;

use App\Modules\ThirdParty\Coupon\Domain\Enums\ThirdPartyCouponActionType;
use DateTimeImmutable;

final readonly class ThirdPartyCouponLogDto
{
    /**
     * @param array<string, mixed> $rawRequest
     * @param array<string, mixed> $rawResponse
     */
    public function __construct(
        public ?int $id,
        public string $logNo,
        public string $channelType,
        public ThirdPartyCouponActionType $actionType,
        public string $requestNo,
        public string $voucherCode,
        public ?string $verifyId,
        public int $userId,
        public int $storeId,
        public bool $successful,
        public string $status,
        public ?string $message = null,
        public array $rawRequest = [],
        public array $rawResponse = [],
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
