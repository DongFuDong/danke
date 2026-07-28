<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Services;

class UserApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'User',
            'status' => 'placeholder',
            'message' => 'User module skeleton is ready.',
            'future_scope' => [
                'auth',
                'profile',
                'session',
            ],
            'boundary_rule' => 'User module owns identity, authentication, and session truth only.',
        ];
    }
}
