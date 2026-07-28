<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\RefundCenter\Application\Services\RefundQueryService;
use App\Modules\RefundCenter\Domain\DTO\RefundQueryDto;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRefundController extends Controller
{
    public function __construct(
        private readonly RefundQueryService $refundQueryService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->refundQueryService->query(new RefundQueryDto(
                refundNo: $request->query('refund_no'),
                businessOrderNo: $request->query('business_order_no'),
                businessType: $request->query('business_type'),
                status: $request->query('status'),
                channelType: $request->query('channel_type'),
                filters: $request->query(),
            ))
        );
    }

    public function review(Request $request, string $refundNo): JsonResponse
    {
        return ApiResponse::success([
            'action' => 'review_refund',
            'status' => 'placeholder',
            'refund_no' => $refundNo,
            'review_payload' => $request->all(),
            'message' => 'Admin refund review skeleton is ready. Repository loading and policy wiring will be filled later.',
        ], 'refund review placeholder', 202);
    }

    public function markManualSucceeded(Request $request, string $refundNo): JsonResponse
    {
        return ApiResponse::success([
            'action' => 'mark_manual_succeeded',
            'status' => 'placeholder',
            'refund_no' => $refundNo,
            'manual_payload' => $request->all(),
            'message' => 'Admin manual refund completion skeleton is ready. Repository loading and evidence checks will be filled later.',
        ], 'manual refund placeholder', 202);
    }
}
