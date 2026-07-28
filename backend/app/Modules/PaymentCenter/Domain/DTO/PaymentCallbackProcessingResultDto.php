<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentCompensationStatus;
use App\Modules\PaymentCenter\Domain\Enums\PaymentProcessStage;

final readonly class PaymentCallbackProcessingResultDto
{
    /**
     * @param array<string, mixed> $result
     * @param list<string> $validationSteps
     * @param list<string> $publishedEvents
     */
    public function __construct(
        public bool $accepted,
        public bool $wasReplayed,
        public PaymentProcessStage $processStage,
        public PaymentCompensationStatus $compensationStatus,
        public array $result = [],
        public array $validationSteps = [],
        public array $publishedEvents = [],
        public bool $needsReconcile = false,
        public bool $needsManualAction = false,
        public int $retryCount = 0,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'accepted' => $this->accepted,
            'was_replayed' => $this->wasReplayed,
            'process_stage' => $this->processStage->value,
            'compensation_status' => $this->compensationStatus->value,
            'validation_steps' => $this->validationSteps,
            'published_events' => $this->publishedEvents,
            'needs_reconcile' => $this->needsReconcile,
            'needs_manual_action' => $this->needsManualAction,
            'retry_count' => $this->retryCount,
            'result' => $this->result,
        ];
    }
}
