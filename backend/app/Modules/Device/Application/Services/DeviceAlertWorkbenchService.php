<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Models\DeviceAlertWorkItem;
use App\Modules\Device\Domain\Entities\DeviceAlert;
use DateTimeImmutable;
use Illuminate\Container\Container;

class DeviceAlertWorkbenchService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_RECOVERED = 'recovered';
    public const STATUS_IGNORED = 'ignored';

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $memoryItems = [];

    private int $nextMemoryId = 1;

    public function ingestAlert(DeviceAlert $alert): array
    {
        if ($this->useMemoryStore()) {
            $item = [
                'id' => $this->nextMemoryId++,
                'device_alert_id' => $alert->id,
                'device_id' => $alert->deviceId,
                'store_id' => $alert->context['store_id'] ?? null,
                'room_id' => $alert->context['room_id'] ?? null,
                'alert_code' => $alert->alertType->value,
                'alert_level' => $alert->alertLevel->value,
                'status' => self::STATUS_PENDING,
                'summary' => $alert->message,
                'assigned_to' => null,
                'assigned_name' => null,
                'ignored_reason' => null,
                'closed_note' => null,
                'resolved_at' => null,
                'last_seen_at' => $alert->occurredAt?->format(DATE_ATOM),
                'payload_json' => $alert->context,
            ];
            $this->memoryItems[$item['id']] = $item;

            return $item;
        }

        $item = DeviceAlertWorkItem::query()->create([
            'device_alert_id' => $alert->id,
            'device_id' => $alert->deviceId,
            'store_id' => $alert->context['store_id'] ?? null,
            'room_id' => $alert->context['room_id'] ?? null,
            'alert_code' => $alert->alertType->value,
            'alert_level' => $alert->alertLevel->value,
            'status' => self::STATUS_PENDING,
            'summary' => $alert->message,
            'last_seen_at' => $alert->occurredAt,
            'payload_json' => $alert->context,
        ]);

        return $item->toArray();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        if ($this->useMemoryStore()) {
            $items = array_values(array_filter(
                $this->memoryItems,
                static function (array $item) use ($filters): bool {
                    foreach (['device_id', 'store_id', 'room_id', 'status', 'alert_code'] as $field) {
                        if (($filters[$field] ?? null) !== null && $filters[$field] !== '' && (string) ($item[$field] ?? '') !== (string) $filters[$field]) {
                            return false;
                        }
                    }

                    return true;
                }
            ));

            return [
                'items' => $items,
                'summary' => [
                    'total' => count($items),
                    'pending' => $this->countMemoryByStatus(self::STATUS_PENDING),
                    'processing' => $this->countMemoryByStatus(self::STATUS_PROCESSING),
                    'recovered' => $this->countMemoryByStatus(self::STATUS_RECOVERED),
                    'ignored' => $this->countMemoryByStatus(self::STATUS_IGNORED),
                ],
            ];
        }

        $query = DeviceAlertWorkItem::query()->orderByDesc('id');

        foreach (['device_id', 'store_id', 'room_id', 'status', 'alert_code'] as $field) {
            if (($filters[$field] ?? null) !== null && $filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }

        $items = $query->limit((int) ($filters['limit'] ?? 100))->get()->map(fn (DeviceAlertWorkItem $item): array => $item->toArray())->all();

        return [
            'items' => $items,
            'summary' => [
                'total' => count($items),
                'pending' => DeviceAlertWorkItem::query()->where('status', self::STATUS_PENDING)->count(),
                'processing' => DeviceAlertWorkItem::query()->where('status', self::STATUS_PROCESSING)->count(),
                'recovered' => DeviceAlertWorkItem::query()->where('status', self::STATUS_RECOVERED)->count(),
                'ignored' => DeviceAlertWorkItem::query()->where('status', self::STATUS_IGNORED)->count(),
            ],
        ];
    }

    public function claim(int $workItemId, int $operatorId = 0, string $operatorName = 'system'): array
    {
        return $this->transition($workItemId, self::STATUS_PROCESSING, [
            'assigned_to' => $operatorId > 0 ? $operatorId : null,
            'assigned_name' => $operatorName,
        ]);
    }

    public function ignore(int $workItemId, string $reason = 'ignored by operator'): array
    {
        return $this->transition($workItemId, self::STATUS_IGNORED, [
            'ignored_reason' => $reason,
            'resolved_at' => new DateTimeImmutable('now'),
        ]);
    }

    public function close(int $workItemId, string $note = 'closed by operator'): array
    {
        return $this->transition($workItemId, self::STATUS_RECOVERED, [
            'closed_note' => $note,
            'resolved_at' => new DateTimeImmutable('now'),
        ]);
    }

    private function transition(int $workItemId, string $status, array $attributes = []): array
    {
        if ($this->useMemoryStore()) {
            $item = $this->memoryItems[$workItemId] ?? null;
            if ($item === null) {
                return [
                    'id' => $workItemId,
                    'status' => $status,
                    'missing' => true,
                ];
            }

            $item = $attributes + $item;
            $item['status'] = $status;
            $item['last_seen_at'] = (new DateTimeImmutable('now'))->format(DATE_ATOM);
            if (isset($item['resolved_at']) && $item['resolved_at'] instanceof DateTimeImmutable) {
                $item['resolved_at'] = $item['resolved_at']->format(DATE_ATOM);
            }
            $this->memoryItems[$workItemId] = $item;

            return $item;
        }

        /** @var DeviceAlertWorkItem|null $item */
        $item = DeviceAlertWorkItem::query()->find($workItemId);
        if ($item === null) {
            return [
                'id' => $workItemId,
                'status' => $status,
                'missing' => true,
            ];
        }

        $item->fill($attributes + [
            'status' => $status,
            'last_seen_at' => new DateTimeImmutable('now'),
        ]);
        $item->save();

        return $item->toArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function testingItems(): array
    {
        return array_values($this->memoryItems);
    }

    private function countMemoryByStatus(string $status): int
    {
        return count(array_filter(
            $this->memoryItems,
            static fn (array $item): bool => (string) ($item['status'] ?? '') === $status,
        ));
    }

    private function useMemoryStore(): bool
    {
        $container = Container::getInstance();

        return $container === null || ! $container->bound('db');
    }
}
