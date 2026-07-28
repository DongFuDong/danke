<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Entities;

final readonly class StoreSubscription
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public string $subscriptionType = 'store_service',
        public string $businessType = 'general',
        public string $status = 'draft',
        public bool $autoRenew = false,
        public ?int $legacyStoreId = null,
        public ?string $serviceStartedAt = null,
        public ?string $serviceExpiredAt = null,
        public ?array $meta = null,
    ) {
    }
}
