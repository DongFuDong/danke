<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Contracts;

interface PaymentCallbackLogRepository
{
    /**
     * @param array<string, mixed> $record
     */
    public function create(array $record): void;
}
