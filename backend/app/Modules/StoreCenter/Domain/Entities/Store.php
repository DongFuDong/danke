<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Entities;

use App\Modules\StoreCenter\Domain\Enums\StoreStatus;

final readonly class Store
{
    /**
     * @param list<string> $storeTypes
     */
    public function __construct(
        public ?int $id,
        public int $franchiseeId,
        public string $name,
        public StoreStatus $status,
        public ?int $legacyStoreId = null,
        public ?string $code = null,
        public string $openStatus = 'closed',
        public string $primaryBusinessType = 'general',
        public array $storeTypes = ['general'],
        public ?string $contactName = null,
        public ?string $contactMobile = null,
        public ?string $geoLat = null,
        public ?string $geoLng = null,
        public ?string $renewedAt = null,
        public ?string $expiredAt = null,
        public ?array $meta = null,
    ) {
    }
}
