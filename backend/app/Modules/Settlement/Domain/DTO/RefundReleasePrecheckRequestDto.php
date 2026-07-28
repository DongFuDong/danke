<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\DTO;

final readonly class RefundReleasePrecheckRequestDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public ?string $businessOrderNo = null,
        public ?int $storeId = null,
        public ?int $franchiseeId = null,
        public string $refundAmount = '0.00',
        public bool $settled = false,
        public array $metadata = [],
    ) {
    }
}
