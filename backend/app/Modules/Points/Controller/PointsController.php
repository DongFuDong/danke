<?php

declare(strict_types=1);

namespace App\Modules\Points\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Points\Application\Services\PointsApplicationService;
use Illuminate\Http\JsonResponse;

class PointsController extends Controller
{
    public function __construct(
        private readonly PointsApplicationService $pointsApplicationService,
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->pointsApplicationService->overview()
        );
    }
}
