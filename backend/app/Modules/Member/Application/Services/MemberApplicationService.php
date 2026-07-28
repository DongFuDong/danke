<?php

declare(strict_types=1);

namespace App\Modules\Member\Application\Services;

class MemberApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'Member',
            'status' => 'placeholder',
            'message' => 'Member module skeleton is ready.',
            'future_scope' => [
                'profile',
                'level',
                'growth',
            ],
            'boundary_rule' => 'Member module owns membership profile, levels, and growth truth only.',
        ];
    }
}
