<?php

declare(strict_types=1);

namespace App\Modules\System\Controller;

use App\Modules\System\Application\Services\AdminAuditCenterService;
use App\Modules\System\Domain\DTO\AdminAccountContext;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class AdminAuditController
{
    public function __construct(
        private AdminAuditCenterService $service,
    ) {}

    public function overview(Request $request): JsonResponse
    {
        /** @var AdminAccountContext $context */
        $context = $request->attributes->get('admin_context');

        return ApiResponse::success($this->service->overview($request->query(), $context));
    }

    public function logs(Request $request): JsonResponse
    {
        /** @var AdminAccountContext $context */
        $context = $request->attributes->get('admin_context');

        return ApiResponse::success($this->service->listLogs($request->query(), $context));
    }

    public function exceptions(Request $request): JsonResponse
    {
        /** @var AdminAccountContext $context */
        $context = $request->attributes->get('admin_context');

        return ApiResponse::success($this->service->listExceptions($request->query(), $context));
    }
}
