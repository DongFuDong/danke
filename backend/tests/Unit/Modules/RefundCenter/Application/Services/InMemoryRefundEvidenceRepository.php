<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Entities\RefundEvidence;
use App\Modules\RefundCenter\Repository\RefundEvidenceRepositoryInterface;

final class InMemoryRefundEvidenceRepository implements RefundEvidenceRepositoryInterface
{
    /**
     * @var list<RefundEvidence>
     */
    public array $items = [];

    public function save(RefundEvidence $evidence): RefundEvidence
    {
        $this->items[] = $evidence;

        return $evidence;
    }
}
