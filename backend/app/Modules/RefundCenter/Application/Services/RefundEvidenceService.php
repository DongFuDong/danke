<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Entities\RefundEvidence;
use App\Modules\RefundCenter\Repository\RefundEvidenceRepositoryInterface;
use DateTimeImmutable;

class RefundEvidenceService
{
    public function __construct(
        private readonly ?RefundEvidenceRepositoryInterface $repository = null,
    ) {
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function store(
        string $refundNo,
        string $evidenceType,
        string $storagePath,
        ?string $remark = null,
        ?int $uploadedBy = null,
        array $metadata = [],
    ): RefundEvidence {
        $evidence = new RefundEvidence(
            id: null,
            refundNo: $refundNo,
            evidenceType: $evidenceType,
            storagePath: $storagePath,
            remark: $remark,
            uploadedBy: $uploadedBy,
            metadata: $metadata,
            createdAt: new DateTimeImmutable(),
        );

        return $this->repository?->save($evidence) ?? $evidence;
    }
}
