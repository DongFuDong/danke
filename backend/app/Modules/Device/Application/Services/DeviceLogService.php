<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceLogRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceLog;
use DateTimeImmutable;

class DeviceLogService
{
    public function __construct(
        private readonly DeviceLogRepositoryInterface $deviceLogRepository,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function append(
        int $deviceId,
        string $logType,
        string $message,
        ?string $projectionKey = null,
        array $payload = [],
        array $context = [],
    ): array {
        $log = $this->deviceLogRepository->append(new DeviceLog(
            id: null,
            deviceId: $deviceId,
            logType: $logType,
            message: $message,
            storeId: isset($context['store_id']) ? (int) $context['store_id'] : null,
            roomId: isset($context['room_id']) ? (int) $context['room_id'] : null,
            orderId: isset($context['order_id']) ? (int) $context['order_id'] : null,
            orderNo: isset($context['order_no']) ? (string) $context['order_no'] : null,
            alertWorkItemId: isset($context['alert_work_item_id']) ? (int) $context['alert_work_item_id'] : null,
            mediaRecordId: isset($context['media_record_id']) ? (int) $context['media_record_id'] : null,
            accessRecordId: isset($context['access_record_id']) ? (int) $context['access_record_id'] : null,
            sourceType: isset($context['source_type']) ? (string) $context['source_type'] : null,
            sourceId: isset($context['source_id']) ? (string) $context['source_id'] : null,
            statusCode: isset($context['status_code']) ? (string) $context['status_code'] : null,
            projectionKey: $projectionKey,
            payload: $payload,
            occurredAt: new DateTimeImmutable('now'),
        ));

        return [
            'module' => 'Device',
            'surface' => 'device_log_write',
            'status' => 'accepted',
            'log' => $log->toArray(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByDeviceId(int $deviceId): array
    {
        return array_map(
            static fn (DeviceLog $log): array => $log->toArray(),
            $this->deviceLogRepository->findByDeviceId($deviceId)
        );
    }

    public function existsByProjectionKey(string $projectionKey): bool
    {
        return $this->deviceLogRepository->existsByProjectionKey($projectionKey);
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function query(array $filters = []): array
    {
        return array_map(
            static fn (DeviceLog $log): array => $log->toArray(),
            $this->deviceLogRepository->query($filters)
        );
    }
}
