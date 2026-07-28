<?php

declare(strict_types=1);

namespace App\Modules\MerchantCleaning\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Device\Controller\DeviceController;
use App\Modules\Merchant\Application\Services\AdminMerchantCollaborationService;
use App\Modules\MerchantOps\Controller\MerchantRoomOpsController;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantCleaningController extends Controller
{
    public function __construct(
        private readonly AdminMerchantCollaborationService $collaborationService,
        private readonly MerchantRoomOpsController $merchantRoomOpsController,
        private readonly DeviceController $deviceController,
    ) {
    }

    public function tasks(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->collaborationService->cleaningTasks([
                'store_id' => $request->attributes->get('current_store_id')
                    ?? $request->query('store_id')
                    ?? $request->header('X-Store-Id'),
                'task_status' => $request->query('task_status'),
            ])
        );
    }

    public function detail(int $taskId, Request $request): JsonResponse
    {
        $payload = $this->collaborationService->cleaningTasks([
            'store_id' => $request->attributes->get('current_store_id')
                ?? $request->query('store_id')
                ?? $request->header('X-Store-Id'),
        ]);

        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        $matched = null;
        foreach ($items as $item) {
            if ((int) ($item['room_id'] ?? 0) === $taskId) {
                $matched = $item;
                break;
            }
        }

        return ApiResponse::success([
            'info' => $matched ?? [],
            'items' => $matched ? [$matched] : [],
            'meta' => [
                'current_page' => 1,
                'page_size' => $matched ? 1 : 0,
                'total' => $matched ? 1 : 0,
                'total_pages' => 1,
            ],
        ]);
    }

    public function start(int $taskId, Request $request): JsonResponse
    {
        $request->merge([
            'action' => 'start_cleaning',
            'remark' => (string) $request->input('remark', 'merchant_cleaning_start'),
        ]);

        return $this->merchantRoomOpsController->transition($taskId, $request);
    }

    public function finish(int $taskId, Request $request): JsonResponse
    {
        $request->merge([
            'action' => 'finish_cleaning',
            'remark' => (string) $request->input('remark', 'merchant_cleaning_finish'),
        ]);

        return $this->merchantRoomOpsController->transition($taskId, $request);
    }

    public function deviceActions(int $taskId, Request $request): JsonResponse
    {
        $payload = $request->all();
        $payload['room_id'] = $payload['room_id'] ?? $payload['carport_id'] ?? $taskId;
        $payload['carport_id'] = $payload['carport_id'] ?? $payload['room_id'] ?? $taskId;

        $deviceRequest = Request::create('/api/merchant/devices/switch', 'POST', $payload, [], [], $request->server->all());

        return $this->deviceController->turnDevice($deviceRequest);
    }
}
