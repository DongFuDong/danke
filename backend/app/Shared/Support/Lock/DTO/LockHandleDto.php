<?php

declare(strict_types=1);

namespace App\Shared\Support\Lock\DTO;

final readonly class LockHandleDto
{
    public function __construct(
        public string $key,
        public string $owner,
        public int $seconds,
        public \DateTimeImmutable $acquiredAt,
        public \DateTimeImmutable $expiresAt,
    ) {
    }
}
