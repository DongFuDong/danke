<?php

declare(strict_types=1);

namespace App\Modules\Points\Application\Services;

class PointsApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'Points',
            'status' => 'placeholder',
            'message' => 'Points module skeleton is ready.',
            'points_mutation_rule' => 'Points balances must change through PointsTransactionService only.',
            'growth_boundary_rule' => 'Growth uses MemberCenter logs and never shares the points account snapshot.',
        ];
    }
}
