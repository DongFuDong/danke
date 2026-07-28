<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\Order\Domain\Events\OrderStarted;

class OrderStartFailureCompensationService
{
    public function __construct(
        private readonly OrderApplicationService $orderApplicationService,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function compensate(DeviceCommandRecordDto $command, string $reason, array $context = []): array
    {
        if ($command->orderNo === null || $command->requestSource !== OrderStarted::class || $command->commandType !== 'OPEN_DOOR') {
            return [
                'status' => 'skipped',
                'reason' => 'command_not_order_start',
                'order_no' => $command->orderNo,
                'command_no' => $command->commandNo,
            ];
        }

        return $this->orderApplicationService->rollbackStartFailure($command->orderNo, $context + [
            'reason' => $reason,
            'command_no' => $command->commandNo,
            'order_no' => $command->orderNo,
            'operator_type' => 'system',
            'source' => 'device_compensation',
        ]);
    }
}
