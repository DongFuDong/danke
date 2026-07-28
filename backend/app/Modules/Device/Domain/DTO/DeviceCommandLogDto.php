<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

final readonly class DeviceCommandLogDto
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public ?int $commandId,
        public string $commandNo,
        public string $logType,
        public ?string $fromStatus,
        public string $toStatus,
        public ?string $message = null,
        public array $payload = [],
    ) {
    }
}
