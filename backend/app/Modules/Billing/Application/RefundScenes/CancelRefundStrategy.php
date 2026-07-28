<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class CancelRefundStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'cancel_refund';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'none',
            'refund_scope' => 'full_before_start',
        ];
    }
}
