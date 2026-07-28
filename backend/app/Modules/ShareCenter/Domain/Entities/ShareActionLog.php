<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class ShareActionLog
{
    /**
     * @param array<string, mixed>|null $payload
     */
    public function __construct(
        public ?int $id,
        public ?string $shareCode,
        public ?string $resourceType,
        public ?string $resourceNo,
        public string $actionType,
        public string $actorType = 'system',
        public ?int $actorId = null,
        public string $result = 'accepted',
        public ?string $controlTokenFingerprint = null,
        public ?array $payload = null,
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
