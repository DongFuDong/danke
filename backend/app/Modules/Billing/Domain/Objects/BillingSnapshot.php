<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Objects;

final readonly class BillingSnapshot
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $snapshotType,
        public BillingResult $billingResult,
        public ?string $orderNo = null,
        public ?string $parentOrderNo = null,
        public ?string $renewalNo = null,
        public array $metadata = [],
    ) {
    }
}
