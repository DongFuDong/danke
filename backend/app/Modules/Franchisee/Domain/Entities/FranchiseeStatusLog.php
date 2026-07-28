<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Domain\Entities;

use App\Modules\Franchisee\Domain\Enums\FranchiseeStatus;

final readonly class FranchiseeStatusLog
{
    public function __construct(
        public ?int $id,
        public int $franchiseeId,
        public FranchiseeStatus $fromStatus,
        public FranchiseeStatus $toStatus,
        public string $reason,
        public ?int $operatorId = null,
        public ?string $occurredAt = null,
    ) {
    }
}
