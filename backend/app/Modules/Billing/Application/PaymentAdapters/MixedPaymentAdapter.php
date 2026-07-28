<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\PaymentAdapters;

use App\Modules\Billing\Domain\Contracts\PaymentAmountAdapterInterface;

class MixedPaymentAdapter implements PaymentAmountAdapterInterface
{
    public function supports(array $snapshot): bool
    {
        $channel = (float) ($snapshot['channel_paid_amount'] ?? 0);
        $principal = (float) ($snapshot['principal_balance_paid_amount'] ?? 0);
        $gift = (float) ($snapshot['gift_balance_paid_amount'] ?? 0);
        $thirdParty = (float) ($snapshot['third_party_voucher_amount'] ?? 0);

        return $channel > 0 && ($principal > 0 || $gift > 0 || $thirdParty > 0);
    }

    public function adapt(array $snapshot): array
    {
        return [
            'type' => 'mixed_payment',
            'channel_paid_amount' => number_format((float) ($snapshot['channel_paid_amount'] ?? 0), 2, '.', ''),
            'principal_balance_paid_amount' => number_format((float) ($snapshot['principal_balance_paid_amount'] ?? 0), 2, '.', ''),
            'gift_balance_paid_amount' => number_format((float) ($snapshot['gift_balance_paid_amount'] ?? 0), 2, '.', ''),
            'third_party_voucher_amount' => number_format((float) ($snapshot['third_party_voucher_amount'] ?? 0), 2, '.', ''),
        ];
    }
}
