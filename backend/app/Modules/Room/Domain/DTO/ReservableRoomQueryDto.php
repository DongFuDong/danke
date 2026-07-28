<?php

declare(strict_types=1);

namespace App\Modules\Room\Domain\DTO;

final readonly class ReservableRoomQueryDto
{
    /**
     * Only idle rooms can participate in the base reservable-room result.
     *
     * @var list<string>
     */
    private const RESERVABLE_STATES = ['IDLE'];

    /**
     * @param list<string> $states
     */
    public function __construct(
        public int $storeId,
        public array $states = ['IDLE'],
        public ?int $roomTypeId = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     */
    public static function fromFilters(array $filters): self
    {
        $rawStates = is_array($filters['states'] ?? null)
            ? $filters['states']
            : [($filters['current_state'] ?? 'IDLE')];

        $states = array_values(array_unique(array_filter(
            array_map(static fn (mixed $state): string => strtoupper(trim((string) $state)), $rawStates),
            static fn (string $state): bool => in_array($state, self::RESERVABLE_STATES, true)
        )));

        return new self(
            storeId: (int) $filters['store_id'],
            states: $states !== [] ? $states : self::RESERVABLE_STATES,
            roomTypeId: isset($filters['room_type_id']) ? (int) $filters['room_type_id'] : null,
        );
    }
}
