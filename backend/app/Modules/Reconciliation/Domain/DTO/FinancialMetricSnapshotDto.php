<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Domain\DTO;

final readonly class FinancialMetricSnapshotDto
{
    public function __construct(
        public string $metricCode,
        public string $metricGroup,
        public string $metricValue,
        public string $metricUnit = 'amount',
        public ?string $metricLabel = null,
    ) {
    }
}
