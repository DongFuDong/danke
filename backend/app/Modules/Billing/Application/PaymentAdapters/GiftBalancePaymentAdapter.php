<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\PaymentAdapters;

use App\Modules\Billing\Domain\Contracts\PaymentAmountAdapterInterface;

class GiftBalancePaymentAdapter implements PaymentAmountAdapterInterface
{
    public function supports(array $snapshot): bool
    {
        return (float) ($snapshot['gift_balance_paid_amount'] ?? 0) > 0;
    }

    public function adapt(array $snapshot): array
    {
        return [
            'type' => 'gift_balance',
            'amount' => number_format((float) ($snapshot['gift_balance_paid_amount'] ?? 0), 2, '.', ''),
        ];
    }
}
