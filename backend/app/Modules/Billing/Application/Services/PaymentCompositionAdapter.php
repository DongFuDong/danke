<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\PaymentAdapters\GiftBalancePaymentAdapter;
use App\Modules\Billing\Application\PaymentAdapters\MixedPaymentAdapter;
use App\Modules\Billing\Application\PaymentAdapters\PrincipalBalancePaymentAdapter;
use App\Modules\Billing\Application\PaymentAdapters\ThirdPartyVoucherPaymentAdapter;
use App\Modules\Billing\Domain\Contracts\PaymentAmountAdapterInterface;

class PaymentCompositionAdapter
{
    /**
     * @param list<PaymentAmountAdapterInterface>|null $adapters
     */
    public function __construct(
        private readonly ?array $adapters = null,
    ) {
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public function adapt(array $snapshot): array
    {
        $channel = (float) ($snapshot['channel_paid_amount'] ?? 0);
        $principal = (float) ($snapshot['principal_balance_paid_amount'] ?? 0);
        $gift = (float) ($snapshot['gift_balance_paid_amount'] ?? 0);
        $thirdParty = (float) ($snapshot['third_party_voucher_amount'] ?? 0);

        $mode = 'online_only';
        if ($channel === 0.0 && ($principal > 0 || $gift > 0)) {
            $mode = 'balance_only';
        } elseif ($channel > 0.0 && ($principal > 0 || $gift > 0 || $thirdParty > 0)) {
            $mode = 'mixed_payment';
        } elseif ($thirdParty > 0.0 && $channel === 0.0 && $principal === 0.0 && $gift === 0.0) {
            $mode = 'third_party_voucher_only';
        }

        $components = [];
        foreach ($this->adapters() as $adapter) {
            if ($adapter->supports($snapshot)) {
                $components[] = $adapter->adapt($snapshot);
            }
        }

        return [
            'payment_mode' => $mode,
            'channel_paid_amount' => number_format($channel, 2, '.', ''),
            'principal_balance_paid_amount' => number_format($principal, 2, '.', ''),
            'gift_balance_paid_amount' => number_format($gift, 2, '.', ''),
            'third_party_voucher_amount' => number_format($thirdParty, 2, '.', ''),
            'components' => $components,
        ];
    }

    /**
     * @return list<PaymentAmountAdapterInterface>
     */
    private function adapters(): array
    {
        return $this->adapters ?? [
            new PrincipalBalancePaymentAdapter(),
            new GiftBalancePaymentAdapter(),
            new ThirdPartyVoucherPaymentAdapter(),
            new MixedPaymentAdapter(),
        ];
    }
}
