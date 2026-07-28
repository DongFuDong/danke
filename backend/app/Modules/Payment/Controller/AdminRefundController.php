<?php

declare(strict_types=1);

namespace App\Modules\Payment\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Order\Application\Services\OrderAdminActionService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminRefundController extends Controller
{
    public function __construct(
        private readonly OrderAdminActionService $orderAdminActionService,
    ) {
    }

    public function store(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'callback_url' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
            'operator_type' => ['nullable', 'string', 'max:32'],
        ])->validate();

        $result = $this->orderAdminActionService->createRefund($orderNo, $validated + $request->all());
        $statusCode = ($result['status'] ?? null) === 'replayed' ? 200 : 201;
        $message = ($result['status'] ?? null) === 'replayed'
            ? 'refund replayed'
            : 'refund transaction created';

        return ApiResponse::success($result, $message, $statusCode);
    }
}
