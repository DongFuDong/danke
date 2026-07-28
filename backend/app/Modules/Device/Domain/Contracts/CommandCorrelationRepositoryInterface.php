<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\CommandCorrelation;

interface CommandCorrelationRepositoryInterface
{
    public function save(CommandCorrelation $correlation): CommandCorrelation;

    /**
     * @param array<string, mixed> $criteria
     */
    public function match(array $criteria): ?CommandCorrelation;

    /**
     * @return list<CommandCorrelation>
     */
    public function all(): array;
}
