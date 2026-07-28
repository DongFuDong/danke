<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Models\DeviceAccessRecord;
use App\Models\DeviceOperationLog;
use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use DateTimeImmutable;
use Illuminate\Container\Container;

class DeviceOpsService
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $memoryOperationLogs = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $memoryAccessRecords = [];

    private int $nextOperationId = 1;

    private int $nextAccessId = 1;

    public function __construct(
        private readonly DeviceLogService $deviceLogService,
        private readonly ?DeviceOpsLogProjector $deviceOpsLogProjector = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function logOperation(array $payload): array
    {
        if ($this->useMemoryStore()) {
            $log = [
                'id' => $this->nextOperationId++,
                'operator_type' => $payload['operator_type'] ?? 'admin',
                'operator_id' => $payload['operator_id'] ?? null,
                'operator_name' => $payload['operator_name'] ?? 'system',
                'device_id' => $payload['device_id'] ?? null,
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'command_no' => $payload['command_no'] ?? null,
                'action_code' => $payload['action_code'] ?? 'unknown',
                'target_type' => $payload['target_type'] ?? 'device',
                'target_id' => $payload['target_id'] ?? null,
                'status' => $payload['status'] ?? 'accepted',
                'note' => $payload['note'] ?? null,
                'payload_json' => $payload,
                'occurred_at' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
            ];
            $this->memoryOperationLogs[$log['id']] = $log;
            $this->logUnifiedAudit($log, $payload);

            return $log;
        }

        $log = DeviceOperationLog::query()->create([
            'operator_type' => $payload['operator_type'] ?? 'admin',
            'operator_id' => $payload['operator_id'] ?? null,
            'operator_name' => $payload['operator_name'] ?? 'system',
            'device_id' => $payload['device_id'] ?? null,
            'store_id' => $payload['store_id'] ?? null,
            'room_id' => $payload['room_id'] ?? null,
            'command_no' => $payload['command_no'] ?? null,
            'action_code' => $payload['action_code'] ?? 'unknown',
            'target_type' => $payload['target_type'] ?? 'device',
            'target_id' => $payload['target_id'] ?? null,
            'status' => $payload['status'] ?? 'accepted',
            'note' => $payload['note'] ?? null,
            'payload_json' => $payload,
            'occurred_at' => new DateTimeImmutable('now'),
        ]);

        if (($payload['device_id'] ?? null) !== null) {
            $this->deviceLogService->append(
                deviceId: (int) $payload['device_id'],
                logType: 'ops.audit',
                message: (string) ($payload['note'] ?? 'Device operation audit record created.'),
                projectionKey: 'device_ops_audit:' . $log->getAttribute('id'),
                payload: $log->toArray(),
                context: [
                    'store_id' => $payload['store_id'] ?? null,
                    'room_id' => $payload['room_id'] ?? null,
                    'source_type' => 'device_operation_log',
                    'source_id' => (string) $log->getAttribute('id'),
                    'status_code' => $payload['status'] ?? 'accepted',
                ],
            );
        }

        return $log->toArray();
    }

    public function retryCommand(string $commandNo, array $operator = []): array
    {
        return $this->logOperation([
            'action_code' => 'command.retry',
            'command_no' => $commandNo,
            'device_id' => $operator['device_id'] ?? null,
            'store_id' => $operator['store_id'] ?? null,
            'room_id' => $operator['room_id'] ?? null,
            'operator_type' => $operator['operator_type'] ?? 'admin',
            'operator_id' => $operator['operator_id'] ?? null,
            'operator_name' => $operator['operator_name'] ?? 'system',
            'status' => 'queued',
            'note' => 'Retry command skeleton accepted.',
        ]);
    }

    public function refreshState(int $deviceId, array $operator = []): array
    {
        return $this->logOperation([
            'action_code' => 'device.state_refresh',
            'device_id' => $deviceId,
            'store_id' => $operator['store_id'] ?? null,
            'room_id' => $operator['room_id'] ?? null,
            'operator_type' => $operator['operator_type'] ?? 'admin',
            'operator_id' => $operator['operator_id'] ?? null,
            'operator_name' => $operator['operator_name'] ?? 'system',
            'status' => 'queued',
            'note' => 'Device state refresh skeleton accepted.',
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function storeAccessRecord(array $payload): array
    {
        if ($this->useMemoryStore()) {
            $record = [
                'id' => $this->nextAccessId++,
                'device_id' => $payload['device_id'] ?? null,
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'order_id' => $payload['order_id'] ?? null,
                'order_no' => $payload['order_no'] ?? null,
                'result_code' => $payload['result_code'] ?? 'success',
                'result_status' => $payload['result_status'] ?? 'success',
                'person_name' => $payload['person_name'] ?? null,
                'credential_type' => $payload['credential_type'] ?? 'face',
                'credential_value' => $payload['credential_value'] ?? null,
                'captured_media_id' => $payload['captured_media_id'] ?? null,
                'abnormal_reason' => $payload['abnormal_reason'] ?? null,
                'payload_json' => $payload,
                'occurred_at' => isset($payload['occurred_at']) ? (new DateTimeImmutable((string) $payload['occurred_at']))->format(DATE_ATOM) : (new DateTimeImmutable('now'))->format(DATE_ATOM),
            ];
            $this->memoryAccessRecords[$record['id']] = $record;
            $this->logUnifiedAccessRecord($record, $payload);

            return $record;
        }

        $record = DeviceAccessRecord::query()->create([
            'device_id' => $payload['device_id'] ?? null,
            'store_id' => $payload['store_id'] ?? null,
            'room_id' => $payload['room_id'] ?? null,
            'order_id' => $payload['order_id'] ?? null,
            'order_no' => $payload['order_no'] ?? null,
            'result_code' => $payload['result_code'] ?? 'success',
            'result_status' => $payload['result_status'] ?? 'success',
            'person_name' => $payload['person_name'] ?? null,
            'credential_type' => $payload['credential_type'] ?? 'face',
            'credential_value' => $payload['credential_value'] ?? null,
            'captured_media_id' => $payload['captured_media_id'] ?? null,
            'abnormal_reason' => $payload['abnormal_reason'] ?? null,
            'payload_json' => $payload,
            'occurred_at' => isset($payload['occurred_at']) ? new DateTimeImmutable((string) $payload['occurred_at']) : new DateTimeImmutable('now'),
        ]);

        if (($payload['device_id'] ?? null) !== null) {
            $this->deviceLogService->append(
                deviceId: (int) $payload['device_id'],
                logType: 'access.recorded',
                message: 'Access record aggregated into unified device evidence stream.',
                projectionKey: 'device_access_record:' . $record->getAttribute('id'),
                payload: $record->toArray(),
                context: [
                    'store_id' => $payload['store_id'] ?? null,
                    'room_id' => $payload['room_id'] ?? null,
                    'order_id' => $payload['order_id'] ?? null,
                    'order_no' => $payload['order_no'] ?? null,
                    'access_record_id' => $record->getAttribute('id'),
                    'media_record_id' => $payload['captured_media_id'] ?? null,
                    'source_type' => 'device_access_record',
                    'source_id' => (string) $record->getAttribute('id'),
                    'status_code' => (string) ($payload['result_status'] ?? 'success'),
                ],
            );
        }

        return $record->toArray();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listOperationLogs(array $filters = []): array
    {
        if ($this->useMemoryStore()) {
            return array_values(array_filter(
                $this->memoryOperationLogs,
                static function (array $log) use ($filters): bool {
                    foreach (['device_id', 'store_id', 'room_id', 'action_code', 'status'] as $field) {
                        if (($filters[$field] ?? null) !== null && $filters[$field] !== '' && (string) ($log[$field] ?? '') !== (string) $filters[$field]) {
                            return false;
                        }
                    }

                    return true;
                }
            ));
        }

        $query = DeviceOperationLog::query()->orderByDesc('occurred_at');

        foreach (['device_id', 'store_id', 'room_id', 'action_code', 'status'] as $field) {
            if (($filters[$field] ?? null) !== null && $filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->limit((int) ($filters['limit'] ?? 100))->get()->map(fn (DeviceOperationLog $log): array => $log->toArray())->all();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listAccessRecords(array $filters = []): array
    {
        if ($this->useMemoryStore()) {
            return array_values(array_filter(
                $this->memoryAccessRecords,
                static function (array $record) use ($filters): bool {
                    foreach (['device_id', 'store_id', 'room_id', 'result_status', 'order_no'] as $field) {
                        if (($filters[$field] ?? null) !== null && $filters[$field] !== '' && (string) ($record[$field] ?? '') !== (string) $filters[$field]) {
                            return false;
                        }
                    }

                    return true;
                }
            ));
        }

        $query = DeviceAccessRecord::query()->orderByDesc('occurred_at');

        foreach (['device_id', 'store_id', 'room_id', 'result_status', 'order_no'] as $field) {
            if (($filters[$field] ?? null) !== null && $filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->limit((int) ($filters['limit'] ?? 100))->get()->map(fn (DeviceAccessRecord $record): array => $record->toArray())->all();
    }

    private function logUnifiedAudit(array $log, array $payload): void
    {
        if (($payload['device_id'] ?? null) === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: (int) $payload['device_id'],
            logType: 'ops.audit',
            message: (string) ($payload['note'] ?? 'Device operation audit record created.'),
            projectionKey: 'device_ops_audit:' . ($log['id'] ?? ''),
            payload: $log,
            context: [
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'source_type' => 'device_operation_log',
                'source_id' => (string) ($log['id'] ?? ''),
                'status_code' => $payload['status'] ?? 'accepted',
            ],
        );
    }

    private function logUnifiedAccessRecord(array $record, array $payload): void
    {
        if (($payload['device_id'] ?? null) === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: (int) $payload['device_id'],
            logType: 'access.recorded',
            message: 'Access record aggregated into unified device evidence stream.',
            projectionKey: 'device_access_record:' . ($record['id'] ?? ''),
            payload: $record,
            context: [
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'order_id' => $payload['order_id'] ?? null,
                'order_no' => $payload['order_no'] ?? null,
                'access_record_id' => $record['id'] ?? null,
                'media_record_id' => $payload['captured_media_id'] ?? null,
                'source_type' => 'device_access_record',
                'source_id' => (string) ($record['id'] ?? ''),
                'status_code' => (string) ($payload['result_status'] ?? 'success'),
            ],
        );
    }

    private function useMemoryStore(): bool
    {
        $container = Container::getInstance();

        return $container === null || ! $container->bound('db');
    }
}
