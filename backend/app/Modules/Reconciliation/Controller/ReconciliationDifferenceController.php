<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Reconciliation\Application\Services\ReconciliationRunService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReconciliationDifferenceController extends Controller
{
    public function __construct(
        private readonly ReconciliationRunService $reconciliationRunService,
    ) {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->reconciliationRunService->listDifferences());
    }

    public function show(string $differenceNo): JsonResponse
    {
        return ApiResponse::success($this->reconciliationRunService->differenceDetail($differenceNo));
    }

    public function resolve(Request $request, string $differenceNo): JsonResponse
    {
        return ApiResponse::success(
            $this->reconciliationRunService->resolveDifference(
                $differenceNo,
                (string) $request->input('action', 'manual_mark_resolved'),
                $request->input('remark'),
            ),
            'difference resolve skeleton accepted',
            202,
        );
    }
}
