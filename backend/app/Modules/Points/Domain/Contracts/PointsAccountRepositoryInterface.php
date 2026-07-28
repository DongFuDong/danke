<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\Contracts;

use App\Modules\Points\Domain\DTO\PointsAccountDto;

interface PointsAccountRepositoryInterface
{
    public function findByUserAndScope(int $userId, string $scopeType, int $scopeId): ?PointsAccountDto;

    public function create(PointsAccountDto $account): PointsAccountDto;

    public function updateSnapshot(PointsAccountDto $account): PointsAccountDto;
}
