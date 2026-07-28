<?php

declare(strict_types=1);

namespace App\Modules\Payment\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Application\Services\OrderPaymentService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderPaymentController extends Controller
{
    public function __construct(
        private readonly OrderPaymentService $orderPaymentService,
    ) {
    }

    public function store(string $orderNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'channel' => ['nullable', 'string', 'max:32'],
            'payer_id' => ['nullable', 'string', 'max:64'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'callback_url' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ])->validate();

        $result = $this->orderPaymentService->createOrderPayment($orderNo, $validated + $request->all());

        $statusCode = ($result['status'] ?? null) === 'replayed' ? 200 : 201;
        $message = ($result['status'] ?? null) === 'replayed'
            ? 'order payment replayed'
            : 'order payment created';

        return ApiResponse::success($result, $message, $statusCode);
    }
}
