<?php

declare(strict_types=1);

namespace App\Modules\Device\Controller;

use App\Http\Controllers\Controller;
use App\Models\DeviceAccessRecord;
use App\Models\DeviceMediaRecord;
use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use App\Modules\Device\Application\Services\DeviceAlertWorkbenchService;
use App\Modules\Device\Application\Services\DeviceHealthDashboardService;
use App\Modules\Device\Application\Services\DeviceLogQueryService;
use App\Modules\Device\Application\Services\DeviceMonitorPortalService;
use App\Modules\Device\Application\Services\DeviceOpsService;
use App\Modules\Device\Application\Services\DeviceReconciliationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDeviceOpsController extends Controller
{
    public function __construct(
        private readonly DeviceLogQueryService $deviceLogQueryService,
        private readonly DeviceAlertWorkbenchService $deviceAlertWorkbenchService,
        private readonly DeviceMonitorPortalService $deviceMonitorPortalService,
        private readonly DeviceOpsService $deviceOpsService,
        private readonly DeviceHealthDashboardService $deviceHealthDashboardService,
        private readonly DeviceReconciliationService $deviceReconciliationService,
        private readonly DeviceOpsLogProjector $deviceOpsLogProjector,
    ) {
    }

    public function logs(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceLogQueryService->search($request->query()));
    }

    public function alertWorkbench(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceAlertWorkbenchService->list($request->query()));
    }

    public function claimAlert(int $workItemId, Request $request): JsonResponse
    {
        $result = $this->deviceAlertWorkbenchService->claim(
            $workItemId,
            (int) ($request->input('operator_id') ?? 0),
            (string) ($request->input('operator_name') ?? 'system'),
        );
        $this->deviceOpsLogProjector->projectWorkItemStatus($result, 'Alert work item claimed.');

        return ApiResponse::success($result);
    }

    public function ignoreAlert(int $workItemId, Request $request): JsonResponse
    {
        $result = $this->deviceAlertWorkbenchService->ignore(
            $workItemId,
            (string) ($request->input('reason') ?? 'ignored by operator'),
        );
        $this->deviceOpsLogProjector->projectWorkItemStatus($result, 'Alert work item ignored.');

        return ApiResponse::success($result);
    }

    public function closeAlert(int $workItemId, Request $request): JsonResponse
    {
        $result = $this->deviceAlertWorkbenchService->close(
            $workItemId,
            (string) ($request->input('note') ?? 'closed by operator'),
        );
        $this->deviceOpsLogProjector->projectWorkItemStatus($result, 'Alert work item closed.');

        return ApiResponse::success($result);
    }

    public function healthDashboard(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceHealthDashboardService->dashboard($request->query()));
    }

    public function healthReports(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceHealthDashboardService->healthReport($request->query()));
    }

    public function linkDetail(Request $request): JsonResponse
    {
        $filters = $request->query();
        $logs = $this->deviceLogQueryService->search($filters);
        $deviceId = isset($filters['device_id']) ? (int) $filters['device_id'] : null;
        $commandNo = isset($filters['command_no']) ? (string) $filters['command_no'] : null;
        $alertWorkItemId = isset($filters['alert_work_item_id']) ? (int) $filters['alert_work_item_id'] : null;

        $operationLogs = $this->deviceOpsService->listOperationLogs([
            'device_id' => $deviceId,
            'limit' => 20,
        ]);
        $accessRecords = $this->deviceOpsService->listAccessRecords([
            'device_id' => $deviceId,
            'order_no' => $filters['order_no'] ?? null,
            'limit' => 20,
        ]);
        $workbench = $this->deviceAlertWorkbenchService->list([
            'device_id' => $deviceId,
            'status' => $filters['status'] ?? null,
            'limit' => 20,
        ]);
        $mediaRecords = DeviceMediaRecord::query()
            ->when($deviceId !== null, fn ($query) => $query->where('device_id', $deviceId))
            ->when($alertWorkItemId !== null, fn ($query) => $query->where('alert_work_item_id', $alertWorkItemId))
            ->orderByDesc('start_at')
            ->limit(20)
            ->get()
            ->map(fn (DeviceMediaRecord $row): array => $row->toArray())
            ->all();

        return ApiResponse::success([
            'query' => $filters,
            'command_no' => $commandNo,
            'device_id' => $deviceId,
            'logs' => $logs,
            'operation_logs' => $operationLogs,
            'access_records' => $accessRecords,
            'alert_workbench' => $workbench,
            'media_records' => $mediaRecords,
            'timeline' => array_values(array_filter([
                ...array_map(
                    static fn (array $item): array => [
                        'kind' => 'log',
                        'occurred_at' => $item['occurred_at'] ?? null,
                        'title' => $item['log_type'] ?? 'log',
                        'message' => $item['message'] ?? '',
                        'status' => $item['status_code'] ?? null,
                        'payload' => $item,
                    ],
                    $logs['items'] ?? []
                ),
                ...array_map(
                    static fn (array $item): array => [
                        'kind' => 'operation',
                        'occurred_at' => $item['occurred_at'] ?? null,
                        'title' => $item['action_code'] ?? 'operation',
                        'message' => $item['note'] ?? '',
                        'status' => $item['status'] ?? null,
                        'payload' => $item,
                    ],
                    $operationLogs
                ),
                ...array_map(
                    static fn (array $item): array => [
                        'kind' => 'alert',
                        'occurred_at' => $item['last_seen_at'] ?? null,
                        'title' => $item['alert_code'] ?? 'alert',
                        'message' => $item['summary'] ?? '',
                        'status' => $item['status'] ?? null,
                        'payload' => $item,
                    ],
                    $workbench['items'] ?? []
                ),
            ])),
            'summary' => [
                'log_total' => count($logs['items'] ?? []),
                'operation_total' => count($operationLogs),
                'access_total' => count($accessRecords),
                'alert_total' => count($workbench['items'] ?? []),
                'media_total' => count($mediaRecords),
            ],
        ]);
    }

    public function evidence(Request $request): JsonResponse
    {
        $filters = $request->query();
        $deviceId = isset($filters['device_id']) ? (int) $filters['device_id'] : null;
        $alertWorkItemId = isset($filters['alert_work_item_id']) ? (int) $filters['alert_work_item_id'] : null;

        $mediaRecords = DeviceMediaRecord::query()
            ->when($deviceId !== null, fn ($query) => $query->where('device_id', $deviceId))
            ->when(isset($filters['store_id']) && $filters['store_id'] !== '', fn ($query) => $query->where('store_id', (int) $filters['store_id']))
            ->when(isset($filters['room_id']) && $filters['room_id'] !== '', fn ($query) => $query->where('room_id', (int) $filters['room_id']))
            ->when(isset($filters['record_type']) && $filters['record_type'] !== '', fn ($query) => $query->where('record_type', (string) $filters['record_type']))
            ->when($alertWorkItemId !== null, fn ($query) => $query->where('alert_work_item_id', $alertWorkItemId))
            ->orderByDesc('start_at')
            ->limit((int) ($filters['limit'] ?? 30))
            ->get()
            ->map(fn (DeviceMediaRecord $row): array => $row->toArray())
            ->all();
        $accessRecords = DeviceAccessRecord::query()
            ->when($deviceId !== null, fn ($query) => $query->where('device_id', $deviceId))
            ->when(isset($filters['store_id']) && $filters['store_id'] !== '', fn ($query) => $query->where('store_id', (int) $filters['store_id']))
            ->when(isset($filters['room_id']) && $filters['room_id'] !== '', fn ($query) => $query->where('room_id', (int) $filters['room_id']))
            ->when(isset($filters['result_status']) && $filters['result_status'] !== '', fn ($query) => $query->where('result_status', (string) $filters['result_status']))
            ->orderByDesc('occurred_at')
            ->limit((int) ($filters['limit'] ?? 30))
            ->get()
            ->map(fn (DeviceAccessRecord $row): array => $row->toArray())
            ->all();

        return ApiResponse::success([
            'stream' => $filters,
            'media_records' => $mediaRecords,
            'access_records' => $accessRecords,
            'snapshot' => collect($mediaRecords)->firstWhere('record_type', 'snapshot'),
            'playback' => collect($mediaRecords)->firstWhere('record_type', 'highlight'),
            'highlight' => collect($mediaRecords)->firstWhere('record_type', 'highlight'),
            'summary' => [
                'media_total' => count($mediaRecords),
                'snapshot_total' => count(array_filter($mediaRecords, static fn (array $item): bool => ($item['record_type'] ?? '') === 'snapshot')),
                'highlight_total' => count(array_filter($mediaRecords, static fn (array $item): bool => ($item['record_type'] ?? '') === 'highlight')),
                'access_total' => count($accessRecords),
                'abnormal_access_total' => count(array_filter($accessRecords, static fn (array $item): bool => ($item['result_status'] ?? '') !== 'success')),
            ],
        ]);
    }

    public function accessRecords(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceOpsService->listAccessRecords($request->query()));
    }

    public function operationLogs(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceOpsService->listOperationLogs($request->query()));
    }

    public function retryCommand(string $commandNo, Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceOpsService->retryCommand($commandNo, $request->all()));
    }

    public function refreshState(int $deviceId, Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceOpsService->refreshState($deviceId, $request->all()));
    }

    public function openMonitorStream(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceMonitorPortalService->openStream($request->all()));
    }

    public function openMonitorPlayback(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceMonitorPortalService->openStream($request->all() + ['stream_type' => 'playback']));
    }

    public function captureSnapshot(Request $request): JsonResponse
    {
        $record = $this->deviceMonitorPortalService->captureSnapshot($request->all());
        if (($record['device_id'] ?? null) !== null) {
            $this->deviceOpsLogProjector->projectWorkItemStatus([
                'id' => $record['alert_work_item_id'] ?? 0,
                'device_id' => $record['device_id'],
                'store_id' => $record['store_id'] ?? null,
                'room_id' => $record['room_id'] ?? null,
                'status' => 'snapshot_attached',
            ], 'Snapshot attached to unified evidence stream.', [
                'media_record' => $record,
            ]);
        }

        return ApiResponse::success($record);
    }

    public function createHighlight(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceMonitorPortalService->createHighlight($request->all()));
    }

    public function storeAccessRecord(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceOpsService->storeAccessRecord($request->all()));
    }

    public function runReconciliation(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceReconciliationService->run($request->all()));
    }

    public function reconciliationRuns(): JsonResponse
    {
        return ApiResponse::success($this->deviceReconciliationService->listRuns());
    }
}
