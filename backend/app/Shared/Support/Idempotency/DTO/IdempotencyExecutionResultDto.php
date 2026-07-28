<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency\DTO;

final readonly class IdempotencyExecutionResultDto
{
    public function __construct(
        public string $status,
        public bool $wasExecuted,
        public bool $wasReplayed,
        public ?int $responseCode = null,
        public mixed $responseBody = null,
    ) {
    }
}
