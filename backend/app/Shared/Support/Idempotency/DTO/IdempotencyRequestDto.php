<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency\DTO;

final readonly class IdempotencyRequestDto
{
    public function __construct(
        public string $idempotencyKey,
        public string $scope,
        public string $requestHash,
        public string $actorType = 'system',
        public ?int $actorId = null,
        public ?string $businessType = null,
        public ?int $businessId = null,
        public int $lockSeconds = 30,
    ) {
    }

    public static function fromPayload(
        string $idempotencyKey,
        string $scope,
        mixed $payload,
        string $actorType = 'system',
        ?int $actorId = null,
        ?string $businessType = null,
        ?int $businessId = null,
        int $lockSeconds = 30,
    ): self {
        return new self(
            idempotencyKey: $idempotencyKey,
            scope: $scope,
            requestHash: self::hashPayload($payload),
            actorType: $actorType,
            actorId: $actorId,
            businessType: $businessType,
            businessId: $businessId,
            lockSeconds: $lockSeconds,
        );
    }

    public static function hashPayload(mixed $payload): string
    {
        return hash('sha256', serialize(self::normalize($payload)));
    }

    private static function normalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[$key] = self::normalize($item);
        }

        if (array_is_list($normalized)) {
            return $normalized;
        }

        ksort($normalized);

        return $normalized;
    }
}
