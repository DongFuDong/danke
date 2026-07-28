<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use DateTimeImmutable;

final readonly class DeviceBinding
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public int $deviceId,
        public string $bindingType,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?string $publicAreaCode = null,
        public array $metadata = [],
        public bool $activeFlag = true,
        public ?DateTimeImmutable $boundAt = null,
        public ?DateTimeImmutable $unboundAt = null,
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
            'binding_type' => $this->bindingType,
            'store_id' => $this->storeId,
            'room_id' => $this->roomId,
            'public_area_code' => $this->publicAreaCode,
            'active_flag' => $this->activeFlag,
            'bound_at' => $this->boundAt?->format(DATE_ATOM),
            'unbound_at' => $this->unboundAt?->format(DATE_ATOM),
            'metadata' => $this->metadata,
        ];
    }
}
