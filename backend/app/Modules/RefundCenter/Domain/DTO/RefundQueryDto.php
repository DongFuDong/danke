<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\DTO;

final readonly class RefundQueryDto
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        public ?string $refundNo = null,
        public ?string $businessOrderNo = null,
        public ?string $businessType = null,
        public ?string $status = null,
        public ?string $channelType = null,
        public array $filters = [],
    ) {
    }
}
