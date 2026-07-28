<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency\DTO;

final readonly class IdempotencyRecordDto
{
    public function __construct(
        public string $idempotencyKey,
        public string $scope,
        public string $actorType,
        public ?int $actorId,
        public ?string $businessType,
        public ?int $businessId,
        public string $requestHash,
        public string $status,
        public ?int $responseCode = null,
        public mixed $responseBody = null,
        public ?\DateTimeImmutable $lockedUntil = null,
        public ?\DateTimeImmutable $finishedAt = null,
    ) {
    }
}
