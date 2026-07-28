<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Domain\Contracts;

use App\Modules\Franchisee\Domain\Entities\Franchisee;
use App\Modules\Franchisee\Domain\Entities\FranchiseeStatusLog;

interface FranchiseeRepositoryInterface
{
    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function paginate(array $filters = []): array;

    public function findById(int $franchiseeId): ?Franchisee;

    public function save(Franchisee $franchisee): Franchisee;

    /**
     * @return array<string, mixed>|null
     */
    public function findDetail(int $franchiseeId): ?array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStatusLogs(int $franchiseeId, int $limit = 20): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStores(int $franchiseeId, int $limit = 200): array;

    /**
     * @return array<string, mixed>
     */
    public function financeSummary(int $franchiseeId): array;

    public function createStatusLog(FranchiseeStatusLog $log): FranchiseeStatusLog;

    public function existsByName(string $name, ?int $exceptId = null): bool;
}
