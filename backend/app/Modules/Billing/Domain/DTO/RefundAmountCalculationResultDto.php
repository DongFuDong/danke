<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\DTO;

final readonly class RefundAmountCalculationResultDto
{
    /**
     * @param list<array<string, mixed>> $lines
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $requestedAmount,
        public string $approvedAmount,
        public string $maxRefundableAmount,
        public bool $exceedsLimit = false,
        public array $lines = [],
        public array $metadata = [],
    ) {
    }
}
