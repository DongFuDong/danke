<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Models\DeviceMediaRecord;
use App\Models\DeviceMonitorStream;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Str;

class DeviceMonitorPortalService
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $memoryStreams = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $memoryMediaRecords = [];

    private int $nextStreamId = 1;

    private int $nextMediaId = 1;

    public function __construct(
        private readonly ?DeviceLogService $deviceLogService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function openStream(array $payload): array
    {
        $deviceId = (int) ($payload['device_id'] ?? 0);

        if ($this->useMemoryStore()) {
            $stream = [
                'id' => $this->nextStreamId++,
                'device_id' => $deviceId,
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'stream_type' => $payload['stream_type'] ?? 'live',
                'vendor_code' => $payload['vendor_code'] ?? 'placeholder',
                'play_url' => $payload['play_url'] ?? sprintf('https://monitor.local/device/%d/live', $deviceId),
                'expires_at' => (new DateTimeImmutable('+30 minutes'))->format(DATE_ATOM),
                'stream_status' => 'ready',
                'metadata_json' => $payload,
            ];
            $this->memoryStreams[$stream['id']] = $stream;

            return $stream;
        }

        $stream = DeviceMonitorStream::query()->create([
            'device_id' => $deviceId,
            'store_id' => $payload['store_id'] ?? null,
            'room_id' => $payload['room_id'] ?? null,
            'stream_type' => $payload['stream_type'] ?? 'live',
            'vendor_code' => $payload['vendor_code'] ?? 'placeholder',
            'play_url' => $payload['play_url'] ?? sprintf('https://monitor.local/device/%d/live', $deviceId),
            'expires_at' => new DateTimeImmutable('+30 minutes'),
            'stream_status' => 'ready',
            'metadata_json' => $payload,
        ]);

        return $stream->toArray();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function captureSnapshot(array $payload): array
    {
        if ($this->useMemoryStore()) {
            $record = [
                'id' => $this->nextMediaId++,
                'device_id' => $payload['device_id'] ?? null,
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'log_id' => $payload['log_id'] ?? null,
                'alert_work_item_id' => $payload['alert_work_item_id'] ?? null,
                'record_type' => 'snapshot',
                'record_url' => $payload['record_url'] ?? 'https://monitor.local/media/' . Str::uuid() . '.jpg',
                'cover_url' => $payload['cover_url'] ?? null,
                'vendor_record_no' => $payload['vendor_record_no'] ?? null,
                'start_at' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
                'end_at' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
                'metadata_json' => $payload,
            ];
            $this->memoryMediaRecords[$record['id']] = $record;
            $this->logMediaRecord($record, 'snapshot.recorded', 'Monitor snapshot linked to unified evidence stream.');

            return $record;
        }

        $record = DeviceMediaRecord::query()->create([
            'device_id' => $payload['device_id'] ?? null,
            'store_id' => $payload['store_id'] ?? null,
            'room_id' => $payload['room_id'] ?? null,
            'log_id' => $payload['log_id'] ?? null,
            'alert_work_item_id' => $payload['alert_work_item_id'] ?? null,
            'record_type' => 'snapshot',
            'record_url' => $payload['record_url'] ?? 'https://monitor.local/media/' . Str::uuid() . '.jpg',
            'cover_url' => $payload['cover_url'] ?? null,
            'vendor_record_no' => $payload['vendor_record_no'] ?? null,
            'start_at' => new DateTimeImmutable('now'),
            'end_at' => new DateTimeImmutable('now'),
            'metadata_json' => $payload,
        ]);

        $array = $record->toArray();
        $this->logMediaRecord($array, 'snapshot.recorded', 'Monitor snapshot linked to unified evidence stream.');

        return $array;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createHighlight(array $payload): array
    {
        if ($this->useMemoryStore()) {
            $record = [
                'id' => $this->nextMediaId++,
                'device_id' => $payload['device_id'] ?? null,
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'log_id' => $payload['log_id'] ?? null,
                'alert_work_item_id' => $payload['alert_work_item_id'] ?? null,
                'record_type' => 'highlight',
                'record_url' => $payload['record_url'] ?? 'https://monitor.local/media/' . Str::uuid() . '.mp4',
                'cover_url' => $payload['cover_url'] ?? null,
                'vendor_record_no' => $payload['vendor_record_no'] ?? null,
                'start_at' => isset($payload['start_at']) ? (new DateTimeImmutable((string) $payload['start_at']))->format(DATE_ATOM) : (new DateTimeImmutable('-5 minutes'))->format(DATE_ATOM),
                'end_at' => isset($payload['end_at']) ? (new DateTimeImmutable((string) $payload['end_at']))->format(DATE_ATOM) : (new DateTimeImmutable('now'))->format(DATE_ATOM),
                'metadata_json' => $payload,
            ];
            $this->memoryMediaRecords[$record['id']] = $record;
            $this->logMediaRecord($record, 'highlight.recorded', 'Monitor highlight linked to unified evidence stream.');

            return $record;
        }

        $record = DeviceMediaRecord::query()->create([
            'device_id' => $payload['device_id'] ?? null,
            'store_id' => $payload['store_id'] ?? null,
            'room_id' => $payload['room_id'] ?? null,
            'log_id' => $payload['log_id'] ?? null,
            'alert_work_item_id' => $payload['alert_work_item_id'] ?? null,
            'record_type' => 'highlight',
            'record_url' => $payload['record_url'] ?? 'https://monitor.local/media/' . Str::uuid() . '.mp4',
            'cover_url' => $payload['cover_url'] ?? null,
            'vendor_record_no' => $payload['vendor_record_no'] ?? null,
            'start_at' => isset($payload['start_at']) ? new DateTimeImmutable((string) $payload['start_at']) : new DateTimeImmutable('-5 minutes'),
            'end_at' => isset($payload['end_at']) ? new DateTimeImmutable((string) $payload['end_at']) : new DateTimeImmutable('now'),
            'metadata_json' => $payload,
        ]);

        $array = $record->toArray();
        $this->logMediaRecord($array, 'highlight.recorded', 'Monitor highlight linked to unified evidence stream.');

        return $array;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function testingMediaRecords(): array
    {
        return array_values($this->memoryMediaRecords);
    }

    /**
     * @param array<string, mixed> $record
     */
    private function logMediaRecord(array $record, string $logType, string $message): void
    {
        $deviceId = isset($record['device_id']) ? (int) $record['device_id'] : 0;
        if ($deviceId <= 0 || $this->deviceLogService === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: $deviceId,
            logType: $logType,
            message: $message,
            projectionKey: $logType . ':' . ($record['id'] ?? ''),
            payload: $record,
            context: [
                'store_id' => $record['store_id'] ?? null,
                'room_id' => $record['room_id'] ?? null,
                'alert_work_item_id' => $record['alert_work_item_id'] ?? null,
                'media_record_id' => $record['id'] ?? null,
                'source_type' => 'device_media_record',
                'source_id' => (string) ($record['id'] ?? ''),
                'status_code' => (string) ($record['record_type'] ?? ''),
            ],
        );
    }

    private function useMemoryStore(): bool
    {
        $container = Container::getInstance();

        return $container === null || ! $container->bound('db');
    }
}
