<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Repository;

use App\Modules\RefundCenter\Domain\Entities\RefundOperationLog;

interface RefundOperationLogRepositoryInterface
{
    public function save(RefundOperationLog $log): RefundOperationLog;
}
