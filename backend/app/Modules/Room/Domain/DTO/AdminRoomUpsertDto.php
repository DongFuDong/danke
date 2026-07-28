<?php

declare(strict_types=1);

namespace App\Modules\Room\Domain\DTO;

final readonly class AdminRoomUpsertDto
{
    /**
     * @param list<int> $tagIds
     * @param array<string, mixed>|null $displayMeta
     * @param array<string, mixed>|null $decisionMeta
     */
    public function __construct(
        public int $storeId,
        public int $roomTypeId,
        public string $name,
        public string $code,
        public int $capacity = 1,
        public string $status = 'draft',
        public int $sort = 0,
        public bool $enabledFlag = true,
        public ?int $legacyCarportId = null,
        public ?array $displayMeta = null,
        public ?array $decisionMeta = null,
        public array $tagIds = [],
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            storeId: (int) $payload['store_id'],
            roomTypeId: (int) $payload['room_type_id'],
            name: trim((string) $payload['name']),
            code: trim((string) $payload['code']),
            capacity: (int) ($payload['capacity'] ?? 1),
            status: (string) ($payload['status'] ?? 'draft'),
            sort: (int) ($payload['sort'] ?? 0),
            enabledFlag: (bool) ($payload['enabled_flag'] ?? true),
            legacyCarportId: isset($payload['legacy_carport_id']) ? (int) $payload['legacy_carport_id'] : null,
            displayMeta: isset($payload['display_meta']) && is_array($payload['display_meta']) ? $payload['display_meta'] : null,
            decisionMeta: isset($payload['decision_meta']) && is_array($payload['decision_meta']) ? $payload['decision_meta'] : null,
            tagIds: array_values(array_map('intval', array_filter(
                is_array($payload['tag_ids'] ?? null) ? $payload['tag_ids'] : [],
                static fn (mixed $value): bool => $value !== null && $value !== ''
            ))),
        );
    }
}
