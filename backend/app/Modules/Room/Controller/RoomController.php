<?php

declare(strict_types=1);

namespace App\Modules\Room\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Room\Application\Services\RoomApplicationService;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    public function __construct(
        private readonly RoomApplicationService $roomApplicationService
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->roomApplicationService->overview()
        );
    }
}
