<?php

declare(strict_types=1);

namespace App\Shared\Queue\Jobs;

use App\Modules\Device\Application\Services\DeviceCommandService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDeviceCommandJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $commandNo,
        public string $commandType,
        public string $requestSource,
        public ?int $deviceId = null,
        public ?int $gatewayId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?string $orderNo = null,
        public array $payload = [],
        public array $context = [],
    ) {
    }

    public function handle(DeviceCommandService $deviceCommandService): void
    {
        $deviceCommandService->dispatchPersistedCommand($this->commandNo);
    }
}
