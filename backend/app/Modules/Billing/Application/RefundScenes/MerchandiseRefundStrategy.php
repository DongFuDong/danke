<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\RefundScenes;

class MerchandiseRefundStrategy extends AbstractRefundSceneStrategy
{
    public function sceneCode(): string
    {
        return 'merchandise_refund';
    }

    protected function deductionRule(array $context = []): array
    {
        return [
            'penalty_mode' => 'goods_after_sale_rule',
            'refund_scope' => 'goods_order',
        ];
    }
}
