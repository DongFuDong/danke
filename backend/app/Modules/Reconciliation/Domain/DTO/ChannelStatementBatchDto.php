<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Domain\DTO;

final readonly class ChannelStatementBatchDto
{
    /**
     * @param list<array<string, mixed>> $rawRows
     */
    public function __construct(
        public string $batchNo,
        public string $channelType,
        public string $statementType,
        public string $statementDate,
        public array $rawRows = [],
        public string $sourceType = 'pull',
    ) {
    }
}
