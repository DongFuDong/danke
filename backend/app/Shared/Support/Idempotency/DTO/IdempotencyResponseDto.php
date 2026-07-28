<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency\DTO;

final readonly class IdempotencyResponseDto
{
    public function __construct(
        public int $responseCode,
        public mixed $responseBody,
    ) {
    }
}
