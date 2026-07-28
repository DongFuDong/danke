<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\DTO;

use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;

final readonly class RefundApplicationDto
{
    /**
     * @param list<RefundItemPayloadDto> $items
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public string $businessOrderNo,
        public string $businessType,
        public string $requestedAmount,
        public string $currency = 'CNY',
        public RefundChannelType $channelType = RefundChannelType::ORIGINAL_PAYMENT,
        public array $items = [],
        public ?string $reason = null,
        public ?string $applicantType = null,
        public ?int $applicantId = null,
        public array $metadata = [],
    ) {
    }
}
