<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Entities;

final readonly class StoreThirdPartyBinding
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public string $channel,
        public string $businessType = 'general',
        public string $bindingStatus = 'draft',
        public ?string $externalStoreId = null,
        public ?string $externalShopId = null,
        public ?string $externalOrgId = null,
        public ?array $payload = null,
        public ?string $boundAt = null,
        public ?string $unboundAt = null,
    ) {
    }
}
