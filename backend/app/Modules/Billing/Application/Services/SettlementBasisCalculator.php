<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

class SettlementBasisCalculator
{
    /**
     * @param array<string, mixed> $snapshot
     * @param array<string, mixed> $ruleVersion
     * @return array<string, mixed>
     */
    public function calculate(array $snapshot, array $ruleVersion): array
    {
        $channelPaid = $this->amount($snapshot['channel_paid_amount'] ?? $snapshot['paid_amount'] ?? '0.00');
        $principal = $this->amount($snapshot['principal_balance_paid_amount'] ?? '0.00');
        $gift = $this->amount($snapshot['gift_balance_paid_amount'] ?? '0.00');
        $thirdParty = $this->amount($snapshot['third_party_subsidy_amount'] ?? '0.00');

        $base = $channelPaid;
        if (($ruleVersion['include_principal_balance_flag'] ?? false) === true) {
            $base += $principal;
        }
        if (($ruleVersion['include_gift_balance_flag'] ?? false) === true) {
            $base += $gift;
        }
        if (($ruleVersion['include_third_party_subsidy_flag'] ?? false) === true) {
            $base += $thirdParty;
        }

        return [
            'settlement_base_mode' => $ruleVersion['settlement_base_mode'] ?? 'channel_paid_only',
            'settlement_base_amount' => $this->format($base),
            'channel_paid_amount' => $this->format($channelPaid),
            'principal_balance_paid_amount' => $this->format($principal),
            'gift_balance_paid_amount' => $this->format($gift),
            'third_party_subsidy_amount' => $this->format($thirdParty),
        ];
    }

    private function amount(mixed $value): float
    {
        return round((float) $value, 2);
    }

    private function format(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
