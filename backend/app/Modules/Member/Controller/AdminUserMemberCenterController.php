<?php

declare(strict_types=1);

namespace App\Modules\Member\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Member\Application\Services\AdminUserMemberCenterService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminUserMemberCenterController extends Controller
{
    public function __construct(
        private readonly AdminUserMemberCenterService $service,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['nullable', 'string', 'max:128'],
            'status' => ['nullable', 'string', 'max:32'],
            'member_status' => ['nullable', 'string', 'max:32'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->service->listUsers($validated));
    }

    public function show(int $userId): JsonResponse
    {
        return ApiResponse::success($this->service->userDetail($userId));
    }

    public function updateStoreProfile(Request $request, int $userId, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'nick_name' => ['nullable', 'string', 'max:128'],
            'admin_remark' => ['nullable', 'string', 'max:500'],
            'last_service_note' => ['nullable', 'string', 'max:500'],
            'meta' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success($this->service->updateStoreProfile($userId, $storeId, $validated));
    }

    public function upsertAccessRestriction(Request $request, int $userId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'restriction_type' => ['required', 'string', 'max:32'],
            'status' => ['nullable', 'string', 'max:32'],
            'reason' => ['nullable', 'string', 'max:500'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'meta' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success($this->service->upsertAccessRestriction($userId, $validated));
    }
}
