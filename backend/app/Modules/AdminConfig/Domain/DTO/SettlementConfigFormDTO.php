<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\DTO;

final readonly class SettlementConfigFormDTO
{
    /**
     * @param array<string, mixed> $scope
     * @param array<string, mixed> $profitSharing
     * @param array<string, mixed> $withdrawal
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public array $scope = [],
        public array $profitSharing = [],
        public array $withdrawal = [],
        public array $meta = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scope' => $this->scope,
            'profit_sharing' => $this->profitSharing,
            'withdrawal' => $this->withdrawal,
            'meta' => $this->meta,
        ];
    }
}
