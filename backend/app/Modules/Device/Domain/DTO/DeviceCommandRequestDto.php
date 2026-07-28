<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

final readonly class DeviceCommandRequestDto
{
    /**
     * @param array<string, mixed> $businessPayload
     * @param array<string, mixed> $commandPayload
     */
    public function __construct(
        public string $commandNo,
        public string $commandType,
        public string $requestSource,
        public ?string $gatewayCode = null,
        public ?string $idempotencyKey = null,
        public ?int $deviceId = null,
        public ?int $gatewayId = null,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?string $orderNo = null,
        public array $businessPayload = [],
        public array $commandPayload = [],
    ) {
    }
}
