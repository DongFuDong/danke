<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\StoreCenter\Application\Services\StoreApplicationService;
use App\Shared\Support\ApiResponse;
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
        return ApiResponse::success(
            $this->storeApplicationService->publicIndex($request->query())
        );
    }

    public function show(int $storeId): JsonResponse
    {
        return ApiResponse::success(
            $this->storeApplicationService->publicShow($storeId)
        );
    }
}
