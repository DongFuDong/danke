<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\RoomCenter\Application\Services\RoomApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantRoomController extends Controller
{
    public function __construct(
        private readonly RoomApplicationService $roomApplicationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->roomApplicationService->merchantIndex($request->query())
        );
    }

    public function show(int $roomId): JsonResponse
    {
        return response()->json(
            $this->roomApplicationService->merchantShow($roomId)
        );
    }
}
