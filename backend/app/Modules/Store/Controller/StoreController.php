<?php

declare(strict_types=1);

namespace App\Modules\Store\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Store\Application\Services\StoreApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function __construct(
        private readonly StoreApplicationService $storeApplicationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->storeApplicationService->index($request->query())
        );
    }

    public function show(int $storeId): JsonResponse
    {
        return response()->json(
            $this->storeApplicationService->show($storeId)
        );
    }
}
