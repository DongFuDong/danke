<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

final readonly class DeviceGatewayResultDto
{
    /**
     * @param array<string, mixed> $rawPayload
     */
    public function __construct(
        public bool $successful,
        public string $gatewayCode,
        public ?string $message = null,
        public ?string $externalMessageId = null,
        public array $rawPayload = [],
    ) {
    }
}
