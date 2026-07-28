<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

class AgentRelationService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $relations = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $logs = [];

    private int $nextId = 1;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsertRelation(array $payload): array
    {
        $relationNo = $this->readString($payload, 'relation_no')
            ?? sprintf('AGR-%04d', $this->nextId);
        $existing = $this->relations[$relationNo] ?? null;
        $now = $payload['occurred_at'] ?? date(DATE_ATOM);

        $relation = [
            'id' => $existing['id'] ?? $this->nextId++,
            'relation_no' => $relationNo,
            'parent_franchisee_id' => $this->readNullableInt($payload['parent_franchisee_id'] ?? null),
            'child_franchisee_id' => $this->readNullableInt($payload['child_franchisee_id'] ?? null),
            'rule_code' => $this->readString($payload, 'rule_code') ?? 'default-agent-rule',
            'status' => $this->readString($payload, 'status') ?? 'active',
            'effective_from' => $payload['effective_from'] ?? null,
            'effective_to' => $payload['effective_to'] ?? null,
            'metadata' => is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            'updated_at' => $now,
            'created_at' => $existing['created_at'] ?? $now,
        ];

        $this->relations[$relationNo] = $relation;
        $this->logs[] = [
            'relation_no' => $relationNo,
            'action' => $existing === null ? 'created' : 'updated',
            'before' => $existing,
            'after' => $relation,
            'occurred_at' => $now,
        ];

        return $relation;
    }

    /**
     * @return array<string, mixed>
     */
    public function disableRelation(string $relationNo, ?string $reason = null): array
    {
        $relation = $this->relations[$relationNo] ?? $this->upsertRelation([
            'relation_no' => $relationNo,
            'status' => 'draft',
        ]);
        $before = $relation;
        $relation['status'] = 'disabled';
        $relation['disabled_reason'] = $reason;
        $relation['updated_at'] = date(DATE_ATOM);
        $this->relations[$relationNo] = $relation;
        $this->logs[] = [
            'relation_no' => $relationNo,
            'action' => 'disabled',
            'before' => $before,
            'after' => $relation,
            'occurred_at' => $relation['updated_at'],
        ];

        return $relation;
    }

    /**
     * @param array<string, mixed> $legacyComRow
     * @return array<string, mixed>
     */
    public function legacyMapping(array $legacyComRow): array
    {
        return [
            'legacy_table' => 'hy_com',
            'legacy_com_id' => $this->readNullableInt($legacyComRow['id'] ?? null),
            'parent_franchisee_id' => $this->readNullableInt($legacyComRow['agent_id'] ?? null),
            'child_franchisee_id' => $this->readNullableInt($legacyComRow['id'] ?? null),
            'relation_status' => ($legacyComRow['status'] ?? 0) ? 'active' : 'disabled',
            'notes' => [
                'Agent relation is separated from franchisee profile and wallet truth.',
                'Status changes must be recorded in franchisee_agent_relation_logs.',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function logs(): array
    {
        return $this->logs;
    }

    private function readNullableInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function readString(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
