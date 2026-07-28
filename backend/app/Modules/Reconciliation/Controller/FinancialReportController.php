<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Reconciliation\Application\Services\FinancialReportCenter;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportCenter $financialReportCenter,
    ) {
    }

    public function dashboard(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->financialReportCenter->dashboard(
                $request->input('payment_facts', []),
                $request->input('third_party_coupon_facts', []),
            )
        );
    }

    public function funnel(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->financialReportCenter->funnel($request->input('events', []))
        );
    }
}
