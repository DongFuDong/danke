<?php

declare(strict_types=1);

namespace App\Modules\Room\Domain\DTO;

final readonly class AdminRoomStateChangeDto
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $action,
        public int $expectedStateVersion = 0,
        public string $operatorType = 'staff',
        public ?int $operatorId = null,
        public ?int $currentOrderId = null,
        public ?string $reason = null,
        public ?string $traceId = null,
        public array $context = [],
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            action: trim((string) $payload['action']),
            expectedStateVersion: (int) ($payload['expected_state_version'] ?? 0),
            operatorType: (string) ($payload['operator_type'] ?? 'staff'),
            operatorId: isset($payload['operator_id']) ? (int) $payload['operator_id'] : null,
            currentOrderId: isset($payload['current_order_id']) ? (int) $payload['current_order_id'] : null,
            reason: isset($payload['reason']) ? trim((string) $payload['reason']) : null,
            traceId: isset($payload['trace_id']) ? trim((string) $payload['trace_id']) : null,
            context: isset($payload['context']) && is_array($payload['context']) ? $payload['context'] : [],
        );
    }
}
