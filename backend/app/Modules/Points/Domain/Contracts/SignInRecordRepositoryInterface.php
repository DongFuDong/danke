<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\Contracts;

use App\Modules\Points\Domain\DTO\SignInRecordDto;

interface SignInRecordRepositoryInterface
{
    public function findByUserAndSignDate(int $userId, string $signDate): ?SignInRecordDto;

    public function latestByUserId(int $userId): ?SignInRecordDto;

    public function create(SignInRecordDto $record): SignInRecordDto;
}
