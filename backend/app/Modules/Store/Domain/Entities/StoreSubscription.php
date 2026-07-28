<?php

declare(strict_types=1);

namespace App\Modules\Store\Domain\Entities;

final readonly class StoreSubscription
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public string $status,
        public ?string $serviceStartedAt = null,
        public ?string $serviceExpiredAt = null,
        public ?int $legacyStoreId = null,
    ) {
    }
}
