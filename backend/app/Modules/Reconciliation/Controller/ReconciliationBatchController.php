<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Reconciliation\Application\Services\ChannelStatementService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReconciliationBatchController extends Controller
{
    public function __construct(
        private readonly ChannelStatementService $channelStatementService,
    ) {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->channelStatementService->listBatches());
    }

    public function show(string $batchNo): JsonResponse
    {
        return ApiResponse::success($this->channelStatementService->detail($batchNo));
    }
}
