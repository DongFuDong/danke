<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Events;

use DateTimeImmutable;

final readonly class DeviceCommandRequested
{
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
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
