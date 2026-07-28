<?php

declare(strict_types=1);

namespace App\Modules\Store\Domain\Entities;

use App\Modules\Store\Domain\Enums\StoreStatus;

final readonly class Store
{
    public function __construct(
        public ?int $id,
        public int $franchiseeId,
        public string $name,
        public StoreStatus $status,
        public ?int $legacyStoreId = null,
        public ?string $code = null,
        public ?string $address = null,
        public ?string $contactMobile = null,
    ) {
    }
}
