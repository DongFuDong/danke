<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\DTO;

final readonly class BillingAuditExplanationDTO
{
    /**
     * @param list<string> $explanationLines
     * @param array<string, mixed> $priceBreakdown
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $mode,
        public string $summary,
        public array $explanationLines = [],
        public array $priceBreakdown = [],
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'summary' => $this->summary,
            'explanation_lines' => $this->explanationLines,
            'price_breakdown' => $this->priceBreakdown,
            'metadata' => $this->metadata,
        ];
    }
}
