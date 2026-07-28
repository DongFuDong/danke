<?php

declare(strict_types=1);

namespace App\Modules\System\Controller;

use App\Modules\System\Application\Services\AdminAuthService;
use App\Modules\System\Domain\DTO\AdminAccountContext;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class AdminAuthController
{
    public function __construct(
        private AdminAuthService $authService,
    ) {}

    public function login(Request $request): JsonResponse
    {
        return ApiResponse::success($this->authService->login($request->all()));
    }

    public function me(Request $request): JsonResponse
    {
        $context = $request->attributes->get('admin_context');

        return ApiResponse::success($context instanceof AdminAccountContext ? $context->toArray() : null);
    }
}
