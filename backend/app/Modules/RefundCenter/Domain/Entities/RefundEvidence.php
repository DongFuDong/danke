<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class RefundEvidence
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?int $id,
        public string $refundNo,
        public string $evidenceType,
        public string $storagePath,
        public ?string $remark = null,
        public ?int $uploadedBy = null,
        public ?array $metadata = null,
        public ?DateTimeImmutable $createdAt = null,
    ) {
    }
}
