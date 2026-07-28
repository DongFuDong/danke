<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use App\Modules\Device\Domain\Enums\HealthStatus;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\StateConfidence;
use App\Modules\Device\Domain\Enums\SwitchStatus;
use DateTimeImmutable;

final readonly class DeviceState
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $pendingState
     * @param array<string, mixed> $capabilityState
     */
    public function __construct(
        public int $deviceId,
        public OnlineStatus $onlineStatus = OnlineStatus::UNKNOWN,
        public HealthStatus $healthStatus = HealthStatus::UNKNOWN,
        public SwitchStatus $switchStatus = SwitchStatus::UNKNOWN,
        public StateConfidence $stateConfidence = StateConfidence::LOW,
        public string $sourceType = 'manual',
        public ?string $projectionKey = null,
        public array $payload = [],
        public array $pendingState = [],
        public array $capabilityState = [],
        public ?DateTimeImmutable $lastSeenAt = null,
        public ?DateTimeImmutable $lastHeartbeatAt = null,
        public ?DateTimeImmutable $lastAckAt = null,
        public ?DateTimeImmutable $lastCommandAt = null,
        public ?string $lastCommandNo = null,
        public ?string $lastReceiptNo = null,
        public ?string $faultCode = null,
        public ?string $faultLevel = null,
        public ?string $faultMessage = null,
        public int $consecutiveFailures = 0,
        public int $consecutiveTimeouts = 0,
        public ?DateTimeImmutable $offlineSinceAt = null,
        public int $stateVersion = 1,
        public ?DateTimeImmutable $reportedAt = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'device_id' => $this->deviceId,
            'online_status' => $this->onlineStatus->value,
            'health_status' => $this->healthStatus->value,
            'switch_status' => $this->switchStatus->value,
            'state_confidence' => $this->stateConfidence->value,
            'source_type' => $this->sourceType,
            'projection_key' => $this->projectionKey,
            'payload' => $this->payload,
            'pending_state' => $this->pendingState,
            'capability_state' => $this->capabilityState,
            'last_seen_at' => $this->lastSeenAt?->format(DATE_ATOM),
            'last_heartbeat_at' => $this->lastHeartbeatAt?->format(DATE_ATOM),
            'last_ack_at' => $this->lastAckAt?->format(DATE_ATOM),
            'last_command_at' => $this->lastCommandAt?->format(DATE_ATOM),
            'last_command_no' => $this->lastCommandNo,
            'last_receipt_no' => $this->lastReceiptNo,
            'fault_code' => $this->faultCode,
            'fault_level' => $this->faultLevel,
            'fault_message' => $this->faultMessage,
            'consecutive_failures' => $this->consecutiveFailures,
            'consecutive_timeouts' => $this->consecutiveTimeouts,
            'offline_since_at' => $this->offlineSinceAt?->format(DATE_ATOM),
            'state_version' => $this->stateVersion,
            'reported_at' => $this->reportedAt?->format(DATE_ATOM),
        ];
    }
}
