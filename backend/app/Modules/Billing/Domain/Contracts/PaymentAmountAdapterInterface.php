<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Contracts;

interface PaymentAmountAdapterInterface
{
    /**
     * @param array<string, mixed> $snapshot
     */
    public function supports(array $snapshot): bool;

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public function adapt(array $snapshot): array;
}
