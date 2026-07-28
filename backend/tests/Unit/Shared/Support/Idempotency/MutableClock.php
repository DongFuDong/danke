<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Support\Idempotency;

final class MutableClock
{
    public function __construct(
        private \DateTimeImmutable $now,
    ) {
    }

    public function __invoke(): \DateTimeImmutable
    {
        return $this->now;
    }
}
