<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Domain\Entities;

final readonly class FranchiseeContract
{
    public function __construct(
        public ?int $id,
        public int $franchiseeId,
        public string $contractNo,
        public string $status,
        public ?string $signedAt = null,
        public ?string $effectiveAt = null,
        public ?string $expiredAt = null,
        public ?int $legacyComId = null,
    ) {
    }
}
