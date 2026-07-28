<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\DTO;

final readonly class RefundReplayDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public ?string $businessOrderNo = null,
        public ?string $businessType = null,
        public array $metadata = [],
    ) {
    }
}
