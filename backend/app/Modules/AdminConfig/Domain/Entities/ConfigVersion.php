<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\Entities;

use App\Modules\AdminConfig\Domain\Enums\ConfigVersionStatus;
use DateTimeImmutable;

final class ConfigVersion
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public int $id,
        public string $configType,
        public string $versionNo,
        public ConfigVersionStatus $declaredStatus,
        public ConfigEffectiveWindow $effectiveWindow,
        public ConfigScopeBinding $scopeBinding,
        public array $payload,
        public array $metadata,
        public DateTimeImmutable $createdAt,
        public ?int $supersededByVersionId = null,
    ) {
    }

    public function currentStatus(DateTimeImmutable $at): ConfigVersionStatus
    {
        if ($this->declaredStatus === ConfigVersionStatus::DRAFT) {
            return ConfigVersionStatus::DRAFT;
        }

        if ($this->declaredStatus === ConfigVersionStatus::SUPERSEDED) {
            return ConfigVersionStatus::SUPERSEDED;
        }

        return $this->effectiveWindow->resolveStatus($at);
    }

    public function supersede(int $byVersionId): void
    {
        $this->declaredStatus = ConfigVersionStatus::SUPERSEDED;
        $this->supersededByVersionId = $byVersionId;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(DateTimeImmutable $at): array
    {
        return [
            'id' => $this->id,
            'config_type' => $this->configType,
            'version_no' => $this->versionNo,
            'declared_status' => $this->declaredStatus->value,
            'current_status' => $this->currentStatus($at)->value,
            'effective_window' => $this->effectiveWindow->toArray(),
            'scope' => $this->scopeBinding->toArray(),
            'payload' => $this->payload,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->format(DATE_ATOM),
            'superseded_by_version_id' => $this->supersededByVersionId,
        ];
    }
}
