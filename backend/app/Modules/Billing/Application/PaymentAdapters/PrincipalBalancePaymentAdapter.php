<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\PaymentAdapters;

use App\Modules\Billing\Domain\Contracts\PaymentAmountAdapterInterface;

class PrincipalBalancePaymentAdapter implements PaymentAmountAdapterInterface
{
    public function supports(array $snapshot): bool
    {
        return (float) ($snapshot['principal_balance_paid_amount'] ?? 0) > 0;
    }

    public function adapt(array $snapshot): array
    {
        return [
            'type' => 'principal_balance',
            'amount' => number_format((float) ($snapshot['principal_balance_paid_amount'] ?? 0), 2, '.', ''),
        ];
    }
}
