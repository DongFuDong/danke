<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Services;

use App\Modules\AdminConfig\Application\Validators\SettlementConfigValidator;
use App\Modules\AdminConfig\Domain\Entities\ConfigVersion;
use DateTimeImmutable;

class SettlementConfigCenter
{
    /**
     * @var list<ConfigVersion>
     */
    private array $versions = [];

    public function __construct(
        private readonly AdminConfigCenter $adminConfigCenter,
        private readonly SettlementConfigValidator $validator,
        private readonly MerchantConfigScopeGuard $scopeGuard,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        return $this->adminConfigCenter->indexVersions('settlement', $this->versions, $filters);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $merchantContext
     * @return array<string, mixed>
     */
    public function save(array $payload, array $merchantContext = []): array
    {
        return $this->adminConfigCenter->registerVersion(
            configType: 'settlement',
            versions: $this->versions,
            validator: $this->validator->validate(...),
            payload: $payload,
            scopeGuard: $this->scopeGuard,
            merchantContext: $merchantContext,
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function resolve(array $context, ?DateTimeImmutable $at = null): array
    {
        return $this->adminConfigCenter->resolveVersion('settlement', $this->versions, $context, $at);
    }

    /**
     * @return list<ConfigVersion>
     */
    public function versions(): array
    {
        return $this->versions;
    }
}
