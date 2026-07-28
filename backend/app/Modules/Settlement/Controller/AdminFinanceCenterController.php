<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Settlement\Application\Services\AdminFinanceCenterService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminFinanceCenterController extends Controller
{
    public function __construct(
        private readonly AdminFinanceCenterService $service,
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'store_id' => ['nullable', 'integer', 'min:1'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->service->overview($validated));
    }

    public function withdrawals(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'request_no' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', 'max:32'],
            'wallet_type' => ['nullable', 'string', 'max:32'],
        ])->validate();

        return ApiResponse::success($this->service->withdrawals($validated));
    }

    public function settlementEntries(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:32'],
            'entry_type' => ['nullable', 'string', 'max:32'],
            'order_no' => ['nullable', 'string', 'max:64'],
        ])->validate();

        return ApiResponse::success($this->service->settlementEntries($validated));
    }

    public function reconciliation(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:32'],
        ])->validate();

        return ApiResponse::success($this->service->reconciliation($validated));
    }
}
