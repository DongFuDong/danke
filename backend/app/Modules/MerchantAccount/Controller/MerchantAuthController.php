<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Controller;

use App\Http\Controllers\Controller;
use App\Modules\MerchantAccount\Application\Services\MerchantAuthService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantAuthController extends Controller
{
    public function __construct(
        private readonly MerchantAuthService $merchantAuthService
    ) {
    }

    public function accountOptions(Request $request): JsonResponse
    {
        return response()->json(
            $this->merchantAuthService->accountOptions(
                (string) $request->input('account', '')
            )
        );
    }

    public function login(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->merchantAuthService->login($request->all())
        );
    }

    public function bindWechat(Request $request): JsonResponse
    {
        return response()->json(
            $this->merchantAuthService->bindWechat($request->all())
        );
    }

    public function logout(Request $request): JsonResponse
    {
        return response()->json(
            $this->merchantAuthService->logout(
                $request->header('X-Session-Id')
            )
        );
    }
}
