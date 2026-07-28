<?php

declare(strict_types=1);

namespace App\Modules\Payment\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Application\Services\AdminPaymentTroubleshootingService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminPaymentTroubleshootingController extends Controller
{
    public function __construct(
        private readonly AdminPaymentTroubleshootingService $service,
    ) {
    }

    public function transactions(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->transactions($this->validateListFilters($request, false)));
    }

    public function transactionDetail(string $paymentTransactionNo): JsonResponse
    {
        $result = $this->service->transactionDetail($paymentTransactionNo);

        if (($result['status'] ?? null) === 'not_found') {
            return ApiResponse::error(140404, 'payment transaction not found', 404, data: $result);
        }

        return ApiResponse::success($result);
    }

    public function refunds(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->refunds($this->validateListFilters($request, true)));
    }

    public function refundDetail(Request $request, string $refundNo): JsonResponse
    {
        $result = $this->service->refundDetail($refundNo, $request->query());

        if (($result['status'] ?? null) === 'not_found') {
            return ApiResponse::error(140404, 'refund not found', 404, data: $result);
        }

        return ApiResponse::success($result);
    }

    public function callbackLogs(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'payment_order_no' => ['nullable', 'string', 'max:64'],
            'payment_transaction_no' => ['nullable', 'string', 'max:64'],
            'order_no' => ['nullable', 'string', 'max:64'],
            'callback_status' => ['nullable', 'string', 'max:32'],
            'callback_type' => ['nullable', 'string', 'max:32'],
            'channel_code' => ['nullable', 'string', 'max:32'],
        ])->validate();

        return ApiResponse::success($this->service->callbackLogs($validated));
    }

    public function diagnostics(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'store_id' => ['nullable', 'integer', 'min:1'],
            'payment_order_no' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', 'max:32'],
        ])->validate();

        return ApiResponse::success($this->service->diagnostics($validated));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateListFilters(Request $request, bool $allowRefundNo): array
    {
        $rules = [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'order_no' => ['nullable', 'string', 'max:64'],
            'legacy_order_no' => ['nullable', 'string', 'max:64'],
            'payment_order_no' => ['nullable', 'string', 'max:64'],
            'payment_transaction_no' => ['nullable', 'string', 'max:64'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:32'],
            'channel_code' => ['nullable', 'string', 'max:32'],
            'business_type' => ['nullable', 'string', 'max:32'],
        ];

        if ($allowRefundNo) {
            $rules['refund_no'] = ['nullable', 'string', 'max:64'];
        }

        return Validator::make($request->query(), $rules)->validate();
    }
}
