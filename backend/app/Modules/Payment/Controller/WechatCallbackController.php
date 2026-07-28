<?php

declare(strict_types=1);

namespace App\Modules\Payment\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Application\Services\PaymentCallbackService;
use App\Modules\Payment\Application\Services\RefundManagementService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WechatCallbackController extends Controller
{
    public function __construct(
        private readonly PaymentCallbackService $paymentCallbackService,
        private readonly RefundManagementService $refundManagementService,
    ) {
    }

    public function pay(Request $request): JsonResponse
    {
        $result = $this->paymentCallbackService->handleWechatPayCallback(
            $request->all(),
            $this->normalizeHeaders($request->headers->all()),
        );

        return ApiResponse::success($result, 'wechat pay callback accepted');
    }

    public function refund(Request $request): JsonResponse
    {
        $result = $this->refundManagementService->handleWechatRefundCallback(
            $request->all(),
            $this->normalizeHeaders($request->headers->all()),
        );

        return ApiResponse::success($result, 'wechat refund callback accepted');
    }

    /**
     * @param array<string, array<int, string>|string> $headers
     * @return array<string, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $key => $value) {
            $normalized[$key] = is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
        }

        return $normalized;
    }
}
