<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Controller;

use App\Http\Controllers\Controller;
use App\Modules\MerchantPermission\Application\Services\MerchantMenuService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantMenuController extends Controller
{
    public function __construct(
        private readonly MerchantMenuService $merchantMenuService
    ) {
    }

    public function tree(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->merchantMenuService->tree($request->query())
        );
    }
}
