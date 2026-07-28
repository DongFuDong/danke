<?php

declare(strict_types=1);

namespace App\Modules\Payment\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Application\Services\PaymentApplicationService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentApplicationService $paymentApplicationService
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->paymentApplicationService->overview()
        );
    }
}
