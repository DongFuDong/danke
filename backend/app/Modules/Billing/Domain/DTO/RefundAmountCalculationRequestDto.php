<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\DTO;

final readonly class RefundAmountCalculationRequestDto
{
    /**
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $businessOrderNo,
        public string $requestedAmount,
        public string $paidAmount = '0.00',
        public string $alreadyRefundedAmount = '0.00',
        public array $items = [],
        public array $metadata = [],
    ) {
    }
}
