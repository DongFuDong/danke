<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\DTO;

final readonly class RefundItemPayloadDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $itemNo,
        public string $itemType,
        public string $requestedAmount,
        public int $quantity = 1,
        public array $metadata = [],
    ) {
    }
}
