<?php

declare(strict_types=1);

namespace App\Modules\Order\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Order\Application\Services\OrderApplicationService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderApplicationService $orderApplicationService
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->orderApplicationService->overview()
        );
    }
}
