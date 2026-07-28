<?php

declare(strict_types=1);

namespace App\Modules\Discount\Domain\DTO;

final readonly class DiscountRollbackResultDTO
{
    /**
     * @param list<array<string, mixed>> $releasedAssets
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $status,
        public string $businessNo,
        public array $releasedAssets = [],
        public bool $idempotent = false,
        public array $metadata = [],
    ) {
    }
}
