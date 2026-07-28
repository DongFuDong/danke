<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Domain\Entities;

final readonly class RoomTemplate
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public ?int $storeTemplateId,
        public string $categoryName,
        public string $businessType,
        public string $roomPrefix,
        public int $roomCount,
        public int $startSequence = 1,
        public bool $requiresSeparateCategory = true,
        public ?array $meta = null,
    ) {
    }
}
