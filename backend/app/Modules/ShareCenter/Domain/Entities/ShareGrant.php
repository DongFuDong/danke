<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class ShareGrant
{
    /**
     * @param list<string> $permissionCodes
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $grantNo,
        public string $shareCode,
        public ?int $granteeUserId,
        public string $permissionLevel = 'readonly',
        public array $permissionCodes = ['share.read'],
        public bool $controlEnabled = false,
        public string $status = 'active',
        public ?DateTimeImmutable $grantedAt = null,
        public ?DateTimeImmutable $expiresAt = null,
        public ?DateTimeImmutable $revokedAt = null,
        public ?array $meta = null,
    ) {
    }
}
