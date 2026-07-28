<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\PaymentCenter\Application\Services\PaymentCenterService;
use Illuminate\Http\JsonResponse;

class PaymentCenterController extends Controller
{
    public function __construct(
        private readonly PaymentCenterService $paymentCenterService,
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->paymentCenterService->overview()
        );
    }
}
