<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Services;

class BenefitApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'Benefit',
            'status' => 'placeholder',
            'message' => 'Benefit module skeleton is ready.',
            'future_scope' => [
                'benefit_templates',
                'member_benefits',
                'benefit_usage_logs',
                'benefit_orders',
            ],
            'boundary_rule' => 'Order module must call BenefitUsageService instead of directly mutating member_benefits.',
        ];
    }
}
