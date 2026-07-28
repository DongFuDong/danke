<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Controller;

use App\Http\Controllers\Controller;
use App\Modules\DataAnalysis\Application\Services\AdminDashboardService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $adminDashboardService,
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'date' => ['nullable', 'date'],
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->adminDashboardService->overview($validated));
    }

    public function revenueTrend(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'date' => ['nullable', 'date'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->adminDashboardService->revenueTrend($validated));
    }

    public function orderTrend(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'date' => ['nullable', 'date'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->adminDashboardService->orderTrend($validated));
    }

    public function alerts(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'date' => ['nullable', 'date'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->adminDashboardService->alerts($validated));
    }
}
