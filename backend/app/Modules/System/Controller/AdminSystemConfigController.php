<?php

declare(strict_types=1);

namespace App\Modules\System\Controller;

use App\Modules\System\Application\Services\AdminSystemConfigCenterService;
use App\Modules\System\Domain\DTO\AdminAccountContext;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

final readonly class AdminSystemConfigController
{
    public function __construct(
        private AdminSystemConfigCenterService $service,
    ) {}

    public function overview(): JsonResponse
    {
        return ApiResponse::success($this->service->overview());
    }

    public function showGroup(string $groupCode): JsonResponse
    {
        try {
            return ApiResponse::success($this->service->group($groupCode));
        } catch (InvalidArgumentException) {
            return ApiResponse::error(140404, 'system config group not found', 404);
        }
    }

    public function updateGroup(Request $request, string $groupCode): JsonResponse
    {
        /** @var AdminAccountContext $context */
        $context = $request->attributes->get('admin_context');

        $validated = Validator::make($request->all(), [
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.config_key' => ['required', 'string', 'max:128'],
            'entries.*.value' => ['present'],
            'change_note' => ['nullable', 'string', 'max:255'],
        ])->validate();

        try {
            return ApiResponse::success(
                $this->service->updateGroup($groupCode, $validated, $context),
                'system config group updated',
            );
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::error(120002, $exception->getMessage(), 422);
        }
    }
}
