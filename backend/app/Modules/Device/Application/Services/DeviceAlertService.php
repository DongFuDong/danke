<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use App\Modules\Device\Domain\Contracts\DeviceAlertRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceAlert;
use App\Modules\Device\Domain\Enums\DeviceAlertLevel;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use DateTimeImmutable;

class DeviceAlertService
{
    public function __construct(
        private readonly DeviceAlertRepositoryInterface $repository,
        private readonly ?DeviceAlertWorkbenchService $workbenchService = null,
        private readonly ?DeviceOpsLogProjector $deviceOpsLogProjector = null,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function raise(
        DeviceAlertType $alertType,
        DeviceAlertLevel $alertLevel,
        string $message,
        ?int $deviceId = null,
        ?string $commandNo = null,
        ?string $receiptNo = null,
        array $context = [],
        bool $escalated = false,
    ): DeviceAlert {
        $alert = $this->repository->append(new DeviceAlert(
            id: null,
            alertType: $alertType,
            alertLevel: $alertLevel,
            deviceId: $deviceId,
            commandNo: $commandNo,
            receiptNo: $receiptNo,
            message: $message,
            context: $context,
            escalated: $escalated,
            occurredAt: new DateTimeImmutable('now'),
        ));

        $workItem = $this->workbenchService?->ingestAlert($alert);
        $this->deviceOpsLogProjector?->projectAlertRaised($alert, $workItem);

        return $alert;
    }
}
