<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Tasks;

use App\Modules\Device\Application\Services\DeviceAlertService;
use App\Modules\Device\Application\Services\DeviceCommandLogService;
use App\Modules\Device\Application\Services\OrderStartFailureCompensationService;
use App\Modules\Device\Application\Services\DeviceRetryPolicyService;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\Enums\DeviceAlertLevel;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Domain\Events\DeviceCommandTimeout;
use DateTimeImmutable;

class DeviceCommandTimeoutScanTask
{
    public function __construct(
        private readonly DeviceCommandRepositoryInterface $repository,
        private readonly DeviceCommandLogService $logService,
        private readonly DeviceAlertService $alertService,
        private readonly DeviceRetryPolicyService $retryPolicyService,
        private readonly OrderStartFailureCompensationService $orderStartFailureCompensationService,
    ) {
    }

    /**
     * @return list<string>
     */
    public function run(?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        $timedOut = [];

        foreach ($this->repository->all() as $command) {
            if ($command->status !== DeviceCommandStatus::SENT) {
                continue;
            }

            $updatedAt = $command->updatedAt ?? $command->createdAt ?? $now;
            $deadline = $updatedAt->modify(sprintf('+%d seconds', $this->retryPolicyService->timeoutSeconds($command)));

            if ($deadline > $now) {
                continue;
            }

            $updated = $this->repository->updateStatus(
                $command->commandNo,
                DeviceCommandStatus::TIMEOUT,
                'Device command timed out.',
            );

            if ($updated === null) {
                continue;
            }

            $this->logService->append(
                commandNo: $updated->commandNo,
                commandId: $updated->id,
                logType: 'command_timeout',
                fromStatus: $command->status->value,
                toStatus: DeviceCommandStatus::TIMEOUT->value,
                message: 'Command timed out waiting for ack.',
            );

            $this->alertService->raise(
                alertType: DeviceAlertType::COMMAND_TIMEOUT,
                alertLevel: DeviceAlertLevel::ERROR,
                message: 'Command timed out waiting for ack.',
                deviceId: $updated->deviceId,
                commandNo: $updated->commandNo,
            );

            event(new DeviceCommandTimeout(
                commandNo: $updated->commandNo,
                deviceId: $updated->deviceId,
                occurredAt: $now,
            ));

            $this->orderStartFailureCompensationService->compensate(
                $updated,
                'device_command_timeout',
                [
                    'occurred_at' => $now->format('Y-m-d H:i:s'),
                ],
            );

            $timedOut[] = $updated->commandNo;
        }

        return $timedOut;
    }
}
