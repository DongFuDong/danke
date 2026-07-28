<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Domain\Entities;

use DateTimeImmutable;

final readonly class InitializationJob
{
    /**
     * @param array<string, mixed> $requestPayload
     * @param array<string, mixed> $templateSnapshot
     * @param array<string, mixed>|null $resultSummary
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public ?int $storeTemplateId,
        public string $jobNo,
        public string $status = 'pending',
        public int $attemptCount = 0,
        public string $currentStep = 'queued',
        public array $requestPayload = [],
        public array $templateSnapshot = [],
        public ?array $resultSummary = null,
        public ?string $failureReason = null,
        public ?DateTimeImmutable $startedAt = null,
        public ?DateTimeImmutable $finishedAt = null,
        public ?array $meta = null,
    ) {
    }
}
