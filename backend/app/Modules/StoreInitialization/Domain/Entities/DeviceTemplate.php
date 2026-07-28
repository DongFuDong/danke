<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Domain\Entities;

final readonly class DeviceTemplate
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public ?int $storeTemplateId,
        public string $businessType,
        public int $deviceType,
        public string $namePattern,
        public bool $perRoom = true,
        public bool $enabled = true,
        public ?array $meta = null,
    ) {
    }
}
