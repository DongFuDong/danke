<?php

declare(strict_types=1);

namespace App\Modules\Notification\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Notification\Application\Services\AdminWechatNotificationLogQueryService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminWechatNotificationLogController extends Controller
{
    public function __construct(
        private readonly AdminWechatNotificationLogQueryService $queryService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->queryService->search($request->query()));
    }
}
