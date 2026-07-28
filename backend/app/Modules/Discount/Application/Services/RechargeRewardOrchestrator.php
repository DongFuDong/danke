<?php

declare(strict_types=1);

namespace App\Modules\Discount\Application\Services;

class RechargeRewardOrchestrator
{
    /**
     * @param array<string, mixed> $rechargeOrder
     * @param list<array<string, mixed>> $rewardRules
     * @return array<string, mixed>
     */
    public function orchestrate(array $rechargeOrder, array $rewardRules = []): array
    {
        $amount = (float) ($rechargeOrder['paid_amount'] ?? $rechargeOrder['amount'] ?? 0);
        $matched = null;

        foreach ($rewardRules as $rule) {
            if ($amount >= (float) ($rule['threshold_amount'] ?? 0)) {
                $matched = $rule;
                break;
            }
        }

        return [
            'action' => 'recharge_reward_orchestrate',
            'status' => $matched === null ? 'no_reward' : 'reward_ready',
            'recharge_order_no' => $rechargeOrder['recharge_order_no'] ?? null,
            'matched_rule' => $matched,
        ];
    }
}
