<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceCommandLogRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandLogDto;

class InMemoryDeviceCommandLogRepository implements DeviceCommandLogRepositoryInterface
{
    /**
     * @var list<DeviceCommandLogDto>
     */
    private array $logs = [];

    public function append(DeviceCommandLogDto $log): void
    {
        $this->logs[] = $log;
    }

    /**
     * @return list<DeviceCommandLogDto>
     */
    public function all(): array
    {
        return $this->logs;
    }
}
