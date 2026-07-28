<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\DTO\DeviceCommandLogDto;

interface DeviceCommandLogRepositoryInterface
{
    public function append(DeviceCommandLogDto $log): void;
}
