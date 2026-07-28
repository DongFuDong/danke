<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

final readonly class DeviceCapability
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public int $deviceId,
        public string $capabilityCode,
        public bool $readable = true,
        public bool $writable = false,
        public bool $executable = false,
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'device_id' => $this->deviceId,
            'capability_code' => $this->capabilityCode,
            'readable' => $this->readable,
            'writable' => $this->writable,
            'executable' => $this->executable,
            'metadata' => $this->metadata,
        ];
    }
}
