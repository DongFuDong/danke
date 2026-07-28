<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Tasks;

use App\Modules\Device\Application\Projectors\DeviceStateProjector;
use App\Modules\Device\Application\Services\DeviceAlertService;
use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;
use App\Modules\Device\Domain\Enums\DeviceAlertLevel;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use DateTimeImmutable;

class DeviceOfflineRefreshTask
{
    public function __construct(
        private readonly DeviceStateRepositoryInterface $stateRepository,
        private readonly DeviceStateProjector $projector,
        private readonly DeviceAlertService $alertService,
    ) {
    }

    /**
     * @return list<int>
     */
    public function run(?DateTimeImmutable $now = null, int $offlineSeconds = 120, int $longOfflineSeconds = 600): array
    {
        $now ??= new DateTimeImmutable('now');
        $affected = [];

        foreach ($this->stateRepository->all() as $state) {
            $lastSeen = $state->lastSeenAt ?? $state->reportedAt;
            if ($lastSeen === null) {
                continue;
            }

            $offlineThreshold = $lastSeen->modify(sprintf('+%d seconds', $offlineSeconds));
            if ($offlineThreshold > $now) {
                continue;
            }

            if ($state->onlineStatus !== OnlineStatus::OFFLINE) {
                $this->projector->project([
                    'device_id' => $state->deviceId,
                    'source_type' => 'offline_refresh',
                    'event_id' => 'offline-refresh:' . $state->deviceId . ':' . $now->getTimestamp(),
                    'online_status' => OnlineStatus::OFFLINE->value,
                    'reported_at' => $now->format(DATE_ATOM),
                    'consecutive_failures' => $state->consecutiveFailures,
                    'consecutive_timeouts' => $state->consecutiveTimeouts,
                ]);

                $this->alertService->raise(
                    alertType: DeviceAlertType::DEVICE_OFFLINE,
                    alertLevel: DeviceAlertLevel::WARNING,
                    message: 'Device marked offline by refresh task.',
                    deviceId: $state->deviceId,
                );
            }

            if ($lastSeen->modify(sprintf('+%d seconds', $longOfflineSeconds)) <= $now) {
                $this->alertService->raise(
                    alertType: DeviceAlertType::DEVICE_LONG_OFFLINE,
                    alertLevel: DeviceAlertLevel::CRITICAL,
                    message: 'Device remains offline for too long.',
                    deviceId: $state->deviceId,
                    context: [
                        'last_seen_at' => $lastSeen->format(DATE_ATOM),
                    ],
                    escalated: true,
                );
            }

            $affected[] = $state->deviceId;
        }

        return $affected;
    }
}
