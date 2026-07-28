<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\DTO;

final readonly class OfflineRefundCompletionDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public string $offlineVoucherNo,
        public ?string $remark = null,
        public ?int $operatorId = null,
        public array $metadata = [],
    ) {
    }
}
