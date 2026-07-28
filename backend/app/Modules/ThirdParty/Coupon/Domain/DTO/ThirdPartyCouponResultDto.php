<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\DTO;

use DateTimeImmutable;

final readonly class ThirdPartyCouponResultDto
{
    public const STATUS_VERIFIED = 'VERIFIED';
    public const STATUS_CONSUMED = 'CONSUMED';
    public const STATUS_QUERIED = 'QUERIED';
    public const STATUS_FAILED = 'FAILED';
    public const STATUS_PLACEHOLDER = 'PLACEHOLDER';

    /**
     * @param array<string, mixed> $rawPayload
     */
    public function __construct(
        public bool $successful,
        public string $status,
        public string $channelType,
        public string $voucherCode,
        public ?string $verifyId = null,
        public ?string $title = null,
        public ?string $amount = null,
        public ?string $message = null,
        public array $rawPayload = [],
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
