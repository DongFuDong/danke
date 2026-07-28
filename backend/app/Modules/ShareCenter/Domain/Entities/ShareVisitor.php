<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class ShareVisitor
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $visitorNo,
        public string $shareCode,
        public ?int $visitorUserId,
        public string $displayName = '',
        public string $permissionLevel = 'readonly',
        public string $status = 'active',
        public ?DateTimeImmutable $lastAccessedAt = null,
        public ?DateTimeImmutable $lastControlledAt = null,
        public ?DateTimeImmutable $revokedAt = null,
        public ?array $meta = null,
    ) {
    }
}
