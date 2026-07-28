<?php

declare(strict_types=1);

namespace App\Modules\Store\Domain\Entities;

use App\Modules\Store\Domain\Enums\StoreStatus;

final readonly class StoreStatusLog
{
    public function __construct(
        public ?int $id,
        public int $storeId,
        public StoreStatus $fromStatus,
        public StoreStatus $toStatus,
        public string $reason,
        public ?int $operatorId = null,
        public ?string $occurredAt = null,
    ) {
    }
}
