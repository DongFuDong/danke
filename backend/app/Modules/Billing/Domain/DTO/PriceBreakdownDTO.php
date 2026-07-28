<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\DTO;

final readonly class PriceBreakdownDTO
{
    /**
     * @param list<array<string, mixed>> $lines
     * @param array<string, mixed> $summary
     */
    public function __construct(
        public array $lines = [],
        public array $summary = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'lines' => $this->lines,
            'summary' => $this->summary,
        ];
    }
}
