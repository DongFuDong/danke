<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Controller;

use App\Http\Controllers\Controller;
use App\Modules\DataAnalysis\Application\Services\BusinessAlertManagementService;
use App\Modules\DataAnalysis\Application\Services\BusinessAlertQueryService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminAlertController extends Controller
{
    public function __construct(
        private readonly BusinessAlertQueryService $businessAlertQueryService,
        private readonly BusinessAlertManagementService $businessAlertManagementService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['pending', 'ignored', 'recovered'])],
            'rule_code' => ['nullable', 'string', 'max:64'],
            'severity' => ['nullable', 'string', Rule::in(['warning', 'critical'])],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'subject_type' => ['nullable', 'string', Rule::in(['store', 'room'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ])->validate();

        return ApiResponse::success($this->businessAlertQueryService->list($validated));
    }

    public function show(int $alertId): JsonResponse
    {
        $detail = $this->businessAlertQueryService->detail($alertId);
        if (($detail['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 170404,
                message: 'business alert not found',
                status: 404,
                data: $detail,
            );
        }

        return ApiResponse::success($detail);
    }

    public function updateStatus(int $alertId, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(['ignored', 'recovered', 'pending'])],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $result = $this->businessAlertManagementService->updateStatus($alertId, $validated);
        if (($result['status'] ?? null) === 'not_found') {
            return ApiResponse::error(
                code: 170404,
                message: 'business alert not found',
                status: 404,
                data: $result,
            );
        }

        return ApiResponse::success($result, 'business alert status updated');
    }
}
