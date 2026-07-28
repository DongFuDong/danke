<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class ShareLink
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $shareCode,
        public ?string $shareToken,
        public ?string $shareControlToken,
        public string $resourceType,
        public string $resourceNo,
        public int $ownerUserId,
        public string $defaultPermissionLevel = 'readonly',
        public string $status = 'active',
        public ?DateTimeImmutable $expiresAt = null,
        public ?DateTimeImmutable $revokedAt = null,
        public ?array $meta = null,
    ) {
    }
}
