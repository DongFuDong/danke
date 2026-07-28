<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\DTO;

use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;

final readonly class RefundExecutionDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public RefundChannelType $channelType,
        public ?string $operatorRemark = null,
        public ?string $paymentOrderNo = null,
        public ?string $paymentRefundNo = null,
        public ?int $operatorId = null,
        public array $metadata = [],
    ) {
    }
}
