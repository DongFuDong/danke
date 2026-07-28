<?php

declare(strict_types=1);

namespace App\Modules\Points\Application\Services;

use App\Modules\Points\Domain\Contracts\PointsAccountRepositoryInterface;
use App\Modules\Points\Domain\DTO\PointsAccountDto;
use App\Modules\Points\Domain\Enums\PointsAccountStatus;

class PointsAccountService
{
    public function __construct(
        private readonly PointsAccountRepositoryInterface $pointsAccountRepository,
    ) {
    }

    public function getOrCreatePlatformAccount(int $userId): PointsAccountDto
    {
        $existing = $this->pointsAccountRepository->findByUserAndScope(
            $userId,
            'platform',
            0,
        );

        if ($existing !== null) {
            return $existing;
        }

        return $this->pointsAccountRepository->create(
            new PointsAccountDto(
                id: null,
                userId: $userId,
                scopeType: 'platform',
                scopeId: 0,
                status: PointsAccountStatus::ACTIVE,
            )
        );
    }

    public function findPlatformAccount(int $userId): ?PointsAccountDto
    {
        return $this->pointsAccountRepository->findByUserAndScope(
            $userId,
            'platform',
            0,
        );
    }
}
