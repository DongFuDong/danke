<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Objects;

use DateTimeImmutable;

final readonly class BillingBreakdownItem
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $code,
        public string $label,
        public string $amount,
        public int $durationSeconds = 0,
        public ?DateTimeImmutable $startAt = null,
        public ?DateTimeImmutable $endAt = null,
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'label' => $this->label,
            'amount' => $this->amount,
            'duration_seconds' => $this->durationSeconds,
            'start_at' => $this->startAt?->format(DATE_ATOM),
            'end_at' => $this->endAt?->format(DATE_ATOM),
            'metadata' => $this->metadata,
        ];
    }
}
