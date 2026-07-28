<?php

declare(strict_types=1);

namespace App\Modules\MerchantFinance\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Settlement\Controller\MerchantWithdrawalController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantWithdrawalRequestController extends Controller
{
    public function __construct(
        private readonly MerchantWithdrawalController $merchantWithdrawalController,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        return $this->merchantWithdrawalController->apply($request);
    }
}
