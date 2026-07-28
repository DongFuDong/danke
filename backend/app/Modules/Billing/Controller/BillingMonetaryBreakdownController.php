<?php

declare(strict_types=1);

namespace App\Modules\Billing\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Application\Services\BillingMonetaryBreakdownService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BillingMonetaryBreakdownController extends Controller
{
    public function __construct(
        private readonly BillingMonetaryBreakdownService $billingMonetaryBreakdownService,
    ) {
    }

    public function order(string $orderNo): JsonResponse
    {
        return ApiResponse::success(
            $this->billingMonetaryBreakdownService->order($orderNo)
        );
    }

    public function renewal(string $renewalNo): JsonResponse
    {
        return ApiResponse::success(
            $this->billingMonetaryBreakdownService->renewal($renewalNo)
        );
    }

    public function refund(string $refundNo): JsonResponse
    {
        return ApiResponse::success(
            $this->billingMonetaryBreakdownService->refund($refundNo)
        );
    }

    public function settlement(string $entryNo): JsonResponse
    {
        return ApiResponse::success(
            $this->billingMonetaryBreakdownService->settlement($entryNo)
        );
    }
}
