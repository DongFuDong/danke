<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Projectors;

use App\Modules\Device\Application\Services\DeviceLogService;
use App\Modules\Device\Application\Services\DeviceStateSnapshotService;
use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceState;
use App\Modules\Device\Domain\Events\DeviceOffline;
use App\Modules\Device\Domain\Events\DeviceOnline;
use App\Modules\Device\Domain\Enums\HealthStatus;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\StateConfidence;
use App\Modules\Device\Domain\Enums\SwitchStatus;
use DateTimeImmutable;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Container\Container;

class DeviceStateProjector
{
    public function __construct(
        private readonly DeviceStateRepositoryInterface $deviceStateRepository,
        private readonly DeviceLogService $deviceLogService,
        private readonly ?DeviceStateSnapshotService $snapshotService = null,
        private readonly ?EventDispatcher $eventDispatcher = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function project(array $payload): array
    {
        $deviceId = (int) ($payload['device_id'] ?? 0);
        $projectionKey = $this->projectionKey($payload);

        if ($this->deviceLogService->existsByProjectionKey($projectionKey)) {
            $state = $this->deviceStateRepository->findByDeviceId($deviceId);

            return [
                'module' => 'Device',
                'surface' => 'device_state_projection',
                'status' => 'duplicate',
                'projection_key' => $projectionKey,
                'state' => $state?->toArray(),
            ];
        }

        $sourceType = (string) ($payload['source_type'] ?? 'device_receipts');
        $reportedAt = isset($payload['reported_at']) && is_string($payload['reported_at'])
            ? new DateTimeImmutable($payload['reported_at'])
            : new DateTimeImmutable('now');
        $current = $this->deviceStateRepository->findByDeviceId($deviceId);
        $nextOnlineStatus = $this->onlineStatus($payload['online_status'] ?? null, $sourceType, $current);
        $nextHealthStatus = $this->healthStatus($payload['health_status'] ?? null, $current);
        $nextSwitchStatus = $this->switchStatus($payload['switch_status'] ?? $payload['on_off'] ?? null, $current);
        $nextConfidence = $this->stateConfidence($payload['state_confidence'] ?? null, $sourceType);

        $state = $this->deviceStateRepository->upsert(new DeviceState(
            deviceId: $deviceId,
            onlineStatus: $nextOnlineStatus,
            healthStatus: $nextHealthStatus,
            switchStatus: $nextSwitchStatus,
            stateConfidence: $nextConfidence,
            sourceType: $sourceType,
            projectionKey: $projectionKey,
            payload: is_array($payload['payload'] ?? null) ? $payload['payload'] : $payload,
            pendingState: is_array($payload['pending_state'] ?? null)
                ? $payload['pending_state']
                : ($current?->pendingState ?? []),
            capabilityState: $this->mergeCapabilityState(
                $current?->capabilityState ?? [],
                is_array($payload['capability_state'] ?? null) ? $payload['capability_state'] : [],
                $payload,
            ),
            lastSeenAt: $reportedAt,
            lastHeartbeatAt: $sourceType === 'heartbeat' ? $reportedAt : ($current?->lastHeartbeatAt),
            lastAckAt: in_array($sourceType, ['ack', 'callback', 'device_receipts'], true)
                ? $reportedAt
                : ($current?->lastAckAt),
            lastCommandAt: isset($payload['last_command_at']) && is_string($payload['last_command_at'])
                ? new DateTimeImmutable($payload['last_command_at'])
                : ($current?->lastCommandAt),
            lastCommandNo: is_string($payload['last_command_no'] ?? null)
                ? $payload['last_command_no']
                : ($current?->lastCommandNo),
            lastReceiptNo: is_string($payload['last_receipt_no'] ?? null)
                ? $payload['last_receipt_no']
                : ($current?->lastReceiptNo),
            faultCode: is_string($payload['fault_code'] ?? null) ? $payload['fault_code'] : ($current?->faultCode),
            faultLevel: is_string($payload['fault_level'] ?? null) ? $payload['fault_level'] : ($current?->faultLevel),
            faultMessage: is_string($payload['fault_message'] ?? null) ? $payload['fault_message'] : ($current?->faultMessage),
            consecutiveFailures: isset($payload['consecutive_failures']) && is_numeric($payload['consecutive_failures'])
                ? (int) $payload['consecutive_failures']
                : ($current?->consecutiveFailures ?? 0),
            consecutiveTimeouts: isset($payload['consecutive_timeouts']) && is_numeric($payload['consecutive_timeouts'])
                ? (int) $payload['consecutive_timeouts']
                : ($current?->consecutiveTimeouts ?? 0),
            offlineSinceAt: $nextOnlineStatus === OnlineStatus::OFFLINE
                ? ($current?->offlineSinceAt ?? $reportedAt)
                : null,
            stateVersion: ($current?->stateVersion ?? 0) + 1,
            reportedAt: $reportedAt,
        ));

        $this->deviceLogService->append(
            deviceId: $deviceId,
            logType: 'state_projected',
            message: 'Device state projection accepted.',
            projectionKey: $projectionKey,
            payload: [
                'source_type' => $sourceType,
                'projected_state' => $state->toArray(),
            ],
        );

        $this->emitConnectivityEvents($current, $state, $sourceType);
        $this->snapshotService?->refresh($deviceId);

        return [
            'module' => 'Device',
            'surface' => 'device_state_projection',
            'status' => 'projected',
            'projection_key' => $projectionKey,
            'state' => $state->toArray(),
        ];
    }

    /**
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $incoming
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function mergeCapabilityState(array $existing, array $incoming, array $payload): array
    {
        $merged = $existing;

        foreach ($incoming as $key => $value) {
            $merged[$key] = $value;
        }

        foreach (['temp', 'mode', 'fan_speed', 'battery', 'infrared', 'door_status'] as $key) {
            if (array_key_exists($key, $payload)) {
                $merged[$key] = $payload[$key];
            }
        }

        return $merged;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function projectionKey(array $payload): string
    {
        $sourceType = (string) ($payload['source_type'] ?? 'device_receipts');
        $eventId = trim((string) ($payload['event_id'] ?? $payload['receipt_id'] ?? $payload['heartbeat_id'] ?? ''));

        if ($eventId !== '') {
            return $sourceType . ':' . $eventId;
        }

        return $sourceType . ':' . sha1(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private function onlineStatus(mixed $value, string $sourceType, ?DeviceState $current): OnlineStatus
    {
        if (is_string($value) && OnlineStatus::tryFrom($value) !== null) {
            return OnlineStatus::from($value);
        }

        if ($sourceType === 'heartbeat') {
            return OnlineStatus::ONLINE;
        }

        return $current?->onlineStatus ?? OnlineStatus::UNKNOWN;
    }

    private function healthStatus(mixed $value, ?DeviceState $current): HealthStatus
    {
        if (is_string($value) && HealthStatus::tryFrom($value) !== null) {
            return HealthStatus::from($value);
        }

        return $current?->healthStatus ?? HealthStatus::UNKNOWN;
    }

    private function switchStatus(mixed $value, ?DeviceState $current): SwitchStatus
    {
        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            return match ($normalized) {
                'on', '1', 'open' => SwitchStatus::ON,
                'off', '0', 'close' => SwitchStatus::OFF,
                default => $current?->switchStatus ?? SwitchStatus::UNKNOWN,
            };
        }

        if (is_int($value)) {
            return $value === 1 ? SwitchStatus::ON : ($value === 0 ? SwitchStatus::OFF : SwitchStatus::UNKNOWN);
        }

        return $current?->switchStatus ?? SwitchStatus::UNKNOWN;
    }

    private function stateConfidence(mixed $value, string $sourceType): StateConfidence
    {
        if (is_string($value) && StateConfidence::tryFrom($value) !== null) {
            return StateConfidence::from($value);
        }

        return match ($sourceType) {
            'heartbeat' => StateConfidence::HIGH,
            'callback' => StateConfidence::MEDIUM,
            default => StateConfidence::LOW,
        };
    }

    private function emitConnectivityEvents(?DeviceState $current, DeviceState $next, string $sourceType): void
    {
        $dispatcher = $this->resolveEventDispatcher();
        if ($dispatcher === null) {
            return;
        }

        $previousStatus = $current?->onlineStatus ?? OnlineStatus::UNKNOWN;

        if ($previousStatus !== OnlineStatus::ONLINE && $next->onlineStatus === OnlineStatus::ONLINE) {
            $dispatcher->dispatch(new DeviceOnline(
                deviceId: $next->deviceId,
                sourceType: $sourceType,
                occurredAt: $next->reportedAt,
            ));
        }

        if ($previousStatus !== OnlineStatus::OFFLINE && $next->onlineStatus === OnlineStatus::OFFLINE) {
            $dispatcher->dispatch(new DeviceOffline(
                deviceId: $next->deviceId,
                sourceType: $sourceType,
                occurredAt: $next->reportedAt,
            ));
        }
    }

    private function resolveEventDispatcher(): ?EventDispatcher
    {
        if ($this->eventDispatcher !== null) {
            return $this->eventDispatcher;
        }

        $container = Container::getInstance();
        if ($container === null || ! $container->bound('events')) {
            return null;
        }

        $dispatcher = $container->make('events');

        return $dispatcher instanceof EventDispatcher ? $dispatcher : null;
    }
}
