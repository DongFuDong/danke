<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class RenewalRefundStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'renewal_refund';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'renewal_delta',
            'refund_scope' => 'renewal_snapshot_delta',
        ];
    }
}
