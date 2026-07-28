<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Domain\Entities;

use App\Modules\Franchisee\Domain\Enums\FranchiseeStatus;

final readonly class Franchisee
{
    public function __construct(
        public ?int $id,
        public string $name,
        public FranchiseeStatus $status,
        public ?int $legacyComId = null,
        public ?int $parentFranchiseeId = null,
        public ?string $contactName = null,
        public ?string $contactMobile = null,
        public ?string $settlementSubjectName = null,
        public ?string $remarks = null,
    ) {
    }
}
