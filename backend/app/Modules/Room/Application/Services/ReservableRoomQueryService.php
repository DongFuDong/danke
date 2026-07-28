<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Services;

use App\Modules\Room\Domain\DTO\ReservableRoomQueryDto;
use App\Modules\Room\Infrastructure\Repositories\DbRoomCrudRepository;

class ReservableRoomQueryService
{
    private readonly DbRoomCrudRepository $roomCrudRepository;

    public function __construct(
        ?DbRoomCrudRepository $roomCrudRepository = null,
    ) {
        $this->roomCrudRepository = $roomCrudRepository ?? new DbRoomCrudRepository();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, filters: array<string, mixed>}
     */
    public function search(array $filters): array
    {
        $dto = ReservableRoomQueryDto::fromFilters($filters);

        return [
            'items' => $this->roomCrudRepository->listReservableRooms($dto),
            'filters' => [
                'store_id' => $dto->storeId,
                'states' => $dto->states,
                'room_type_id' => $dto->roomTypeId,
            ],
        ];
    }
}
