<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

class RenewalAmountCalculator
{
    /**
     * @param array<string, mixed> $beforeSnapshot
     * @param array<string, mixed> $afterSnapshot
     * @return array<string, mixed>
     */
    public function calculate(array $beforeSnapshot, array $afterSnapshot): array
    {
        $before = $this->amount($beforeSnapshot['summary_amount'] ?? $beforeSnapshot['final_amount'] ?? '0.00');
        $after = $this->amount($afterSnapshot['summary_amount'] ?? $afterSnapshot['final_amount'] ?? '0.00');
        $diff = $after - $before;

        return [
            'before_snapshot_amount' => $this->format($before),
            'after_snapshot_amount' => $this->format($after),
            'renewal_amount' => $this->format(max(0, $diff)),
            'admin_gift_amount' => $this->format(max(0, -$diff)),
            'status' => $diff >= 0 ? 'renewal_charge' : 'admin_gift',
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
