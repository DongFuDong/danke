<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use DateTimeImmutable;

final readonly class DeviceCommandRecordDto
{
    /**
     * @param array<string, mixed> $businessPayload
     * @param array<string, mixed> $commandPayload
     */
    public function __construct(
        public ?int $id,
        public string $commandNo,
        public string $commandType,
        public string $gatewayCode,
        public string $requestSource,
        public DeviceCommandStatus $status,
        public ?string $idempotencyKey = null,
        public ?int $deviceId = null,
        public ?int $gatewayId = null,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?string $orderNo = null,
        public array $businessPayload = [],
        public array $commandPayload = [],
        public ?string $failureReason = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
