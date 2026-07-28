<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class InUseAbnormalRefundStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'in_use_abnormal_refund';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'deduct_used_duration',
            'refund_scope' => 'partial_in_use',
        ];
    }
}
