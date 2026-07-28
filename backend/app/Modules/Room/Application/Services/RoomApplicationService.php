<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Services;

class RoomApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'Room',
            'status' => 'placeholder',
            'message' => 'Room module skeleton is ready.',
        ];
    }
}
