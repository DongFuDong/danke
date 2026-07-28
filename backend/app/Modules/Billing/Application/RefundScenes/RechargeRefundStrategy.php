<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class RechargeRefundStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'recharge_refund';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'wallet_recharge_reversal',
            'refund_scope' => 'recharge_order',
        ];
    }
}
