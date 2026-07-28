<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\Contracts;

use App\Modules\Points\Domain\DTO\PointsTransactionDto;

interface PointsTransactionRepositoryInterface
{
    public function findByIdempotencyKey(string $idempotencyKey): ?PointsTransactionDto;

    public function create(PointsTransactionDto $transaction): PointsTransactionDto;
}
