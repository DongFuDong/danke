<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Repository;

use App\Modules\RefundCenter\Domain\Entities\RefundEvidence;

interface RefundEvidenceRepositoryInterface
{
    public function save(RefundEvidence $evidence): RefundEvidence;
}
