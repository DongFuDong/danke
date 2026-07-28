<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

final readonly class DeviceCommandRequest
{
    /**
     * @param array<string, mixed> $businessPayload
     */
    public function __construct(
        public string $commandType,
        public int $deviceId,
        public ?int $gatewayId = null,
        public string $requestSource = 'manual',
        public string $requestSourceNo = '',
        public string $requestActorType = 'system',
        public ?int $requestActorId = null,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?int $bookingId = null,
        public string $dispatchMode = 'SYNC_TRY',
        public array $businessPayload = [],
        public ?string $idempotencyKey = null,
        public ?string $remark = null,
    ) {
    }
}
