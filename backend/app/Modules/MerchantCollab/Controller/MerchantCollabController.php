<?php

declare(strict_types=1);

namespace App\Modules\MerchantCollab\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Merchant\Application\Services\AdminMerchantCollaborationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantCollabController extends Controller
{
    public function __construct(
        private readonly AdminMerchantCollaborationService $collaborationService,
    ) {
    }

    public function staff(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->collaborationService->cleaners([
                'store_id' => $request->attributes->get('current_store_id')
                    ?? $request->query('store_id')
                    ?? $request->header('X-Store-Id'),
            ])
        );
    }

    public function visitors(Request $request): JsonResponse
    {
        $items = $this->mockVisitors($request);

        return ApiResponse::success([
            'items' => $items,
            'meta' => [
                'current_page' => 1,
                'page_size' => count($items),
                'total' => count($items),
                'total_pages' => 1,
            ],
        ]);
    }

    public function visitorDetail(int $visitorId, Request $request): JsonResponse
    {
        $items = $this->mockVisitors($request);
        $matched = null;
        foreach ($items as $item) {
            if ((int) ($item['id'] ?? 0) === $visitorId) {
                $matched = $item;
                break;
            }
        }

        return ApiResponse::success([
            'info' => $matched ?? [],
            'list' => $matched ? [$matched] : [],
            'meta' => [
                'current_page' => 1,
                'page_size' => $matched ? 1 : 0,
                'total' => $matched ? 1 : 0,
                'total_pages' => 1,
            ],
        ]);
    }

    public function updateVisitor(int $visitorId, Request $request): JsonResponse
    {
        return ApiResponse::success([
            'id' => $visitorId,
            ...$request->all(),
            'updated_at' => now()->toDateTimeString(),
        ], 'visitor updated');
    }

    public function reminders(Request $request): JsonResponse
    {
        $storeId = (int) ($request->attributes->get('current_store_id') ?? $request->query('store_id') ?? $request->header('X-Store-Id') ?? 0);

        $items = [[
            'id' => $storeId > 0 ? $storeId : 1,
            'store_id' => $storeId > 0 ? $storeId : 1,
            'store_name' => '当前门店',
            'room_name' => '默认提醒规则',
            'type' => '1',
            'tnUseTimeLong' => 7200,
            'tnTimeLong' => 14400,
            'remind_enabled' => 1,
            'updated_at' => now()->toDateTimeString(),
            'remark' => '超过阈值后提醒店员处理房间与客户跟进',
        ]];

        return ApiResponse::success([
            'items' => $items,
            'meta' => [
                'current_page' => 1,
                'page_size' => count($items),
                'total' => count($items),
                'total_pages' => 1,
            ],
        ]);
    }

    public function updateReminders(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'items' => [[
                ...$request->all(),
                'updated_at' => now()->toDateTimeString(),
            ]],
        ], 'reminder settings updated');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mockVisitors(Request $request): array
    {
        $storeId = (int) ($request->attributes->get('current_store_id') ?? $request->query('store_id') ?? $request->header('X-Store-Id') ?? 0);

        return [
            [
                'id' => 1,
                'visitor_id' => 1,
                'store_id' => $storeId,
                'name' => '示例客户A',
                'nickname' => '示例客户A',
                'mobile' => '13800000001',
                'note' => '近 30 天有到店消费记录',
                'is_admin' => 0,
                'is_blacklist' => 0,
                'is_visit_prompt' => 1,
                'door_name' => '前台门禁',
                'created_at' => now()->subDays(3)->toDateTimeString(),
            ],
            [
                'id' => 2,
                'visitor_id' => 2,
                'store_id' => $storeId,
                'name' => '示例客户B',
                'nickname' => '示例客户B',
                'mobile' => '13800000002',
                'note' => '重点维护客户',
                'is_admin' => 1,
                'is_blacklist' => 0,
                'is_visit_prompt' => 1,
                'door_name' => '包间门禁',
                'created_at' => now()->subDays(7)->toDateTimeString(),
            ],
        ];
    }
}
