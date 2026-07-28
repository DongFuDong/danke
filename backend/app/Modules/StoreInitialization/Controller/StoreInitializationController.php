<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Controller;

use App\Http\Controllers\Controller;
use App\Modules\StoreInitialization\Application\Services\InitializationPreviewService;
use App\Modules\StoreInitialization\Application\Services\StoreInitializationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreInitializationController extends Controller
{
    public function __construct(
        private readonly StoreInitializationService $storeInitializationService,
        private readonly InitializationPreviewService $initializationPreviewService,
    ) {
    }

    public function preview(Request $request): JsonResponse
    {
        return ApiResponse::success($this->initializationPreviewService->preview($request->all()));
    }

    public function create(Request $request): JsonResponse
    {
        return ApiResponse::success($this->storeInitializationService->createJob($request->all()), 'store initialization job created', 201);
    }

    public function retry(int $jobId): JsonResponse
    {
        return ApiResponse::success($this->storeInitializationService->retryJob($jobId), 'store initialization job retried');
    }

    public function logs(int $jobId): JsonResponse
    {
        return ApiResponse::success($this->storeInitializationService->logs($jobId));
    }
}
