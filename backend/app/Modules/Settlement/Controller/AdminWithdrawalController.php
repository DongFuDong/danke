<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Settlement\Application\Services\WithdrawalAuditService;
use App\Modules\Settlement\Application\Services\WithdrawalPayoutService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminWithdrawalController extends Controller
{
    public function __construct(
        private readonly WithdrawalAuditService $withdrawalAuditService,
        private readonly WithdrawalPayoutService $withdrawalPayoutService,
    ) {
    }

    public function approve(Request $request, string $requestNo): JsonResponse
    {
        return ApiResponse::success(
            $this->withdrawalAuditService->approve($requestNo, (int) $request->input('operator_id', 0)),
            'withdraw approve skeleton accepted',
            202,
        );
    }

    public function reject(Request $request, string $requestNo): JsonResponse
    {
        return ApiResponse::success(
            $this->withdrawalAuditService->reject(
                $requestNo,
                (int) $request->input('operator_id', 0),
                (string) $request->input('reason', 'manual reject'),
            ),
            'withdraw reject skeleton accepted',
            202,
        );
    }

    public function retryPayout(Request $request, string $requestNo): JsonResponse
    {
        return ApiResponse::success(
            $this->withdrawalPayoutService->retry($requestNo),
            'withdraw retry skeleton accepted',
            202,
        );
    }
}
