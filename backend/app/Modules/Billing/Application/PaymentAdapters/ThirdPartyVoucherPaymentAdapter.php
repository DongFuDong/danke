<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\PaymentAdapters;

use App\Modules\Billing\Domain\Contracts\PaymentAmountAdapterInterface;

class ThirdPartyVoucherPaymentAdapter implements PaymentAmountAdapterInterface
{
    public function supports(array $snapshot): bool
    {
        return (float) ($snapshot['third_party_voucher_amount'] ?? 0) > 0;
    }

    public function adapt(array $snapshot): array
    {
        return [
            'type' => 'third_party_voucher',
            'amount' => number_format((float) ($snapshot['third_party_voucher_amount'] ?? 0), 2, '.', ''),
        ];
    }
}
