<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Tasks;

use App\Modules\Device\Application\Services\DeviceCommandLogService;
use App\Modules\Device\Application\Services\DeviceCommandService;
use App\Modules\Device\Application\Services\DeviceRetryPolicyService;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;

class DeviceCommandRetryTask
{
    public function __construct(
        private readonly DeviceCommandRepositoryInterface $repository,
        private readonly DeviceCommandLogService $logService,
        private readonly DeviceRetryPolicyService $retryPolicyService,
        private readonly DeviceCommandService $deviceCommandService,
    ) {
    }

    /**
     * @return list<string>
     */
    public function run(): array
    {
        $retried = [];

        foreach ($this->repository->all() as $command) {
            if (! $this->retryPolicyService->shouldRetry($command)) {
                continue;
            }

            $updated = $this->repository->updateStatus(
                $command->commandNo,
                DeviceCommandStatus::RETRYING,
                $command->failureReason,
            );

            if ($updated === null) {
                continue;
            }

            $this->logService->append(
                commandNo: $updated->commandNo,
                commandId: $updated->id,
                logType: 'command_retrying',
                fromStatus: $command->status->value,
                toStatus: DeviceCommandStatus::RETRYING->value,
                message: 'Command moved into retrying state.',
            );

            $retryCount = (int) ($updated->commandPayload['retry_count'] ?? 0);
            $updated = $this->repository->replaceCommandPayload(
                $updated->commandNo,
                array_merge($updated->commandPayload, ['retry_count' => $retryCount + 1]),
            ) ?? $updated;

            $pending = $this->repository->updateStatus(
                $updated->commandNo,
                DeviceCommandStatus::PENDING,
                null,
            ) ?? $updated;

            $this->logService->append(
                commandNo: $pending->commandNo,
                commandId: $pending->id,
                logType: 'command_requeued',
                fromStatus: DeviceCommandStatus::RETRYING->value,
                toStatus: DeviceCommandStatus::PENDING->value,
                message: 'Command re-queued for retry dispatch.',
                payload: ['retry_count' => (int) ($pending->commandPayload['retry_count'] ?? 0)],
            );

            $this->deviceCommandService->dispatchPersistedCommand($pending->commandNo);

            $retried[] = $pending->commandNo;
        }

        return $retried;
    }
}
