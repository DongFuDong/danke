<?php

declare(strict_types=1);

namespace App\Modules\Room\Domain\Events;

use DateTimeImmutable;

final readonly class CleaningFinished
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public ?int $storeId = null,
        public ?int $roomId = null,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
