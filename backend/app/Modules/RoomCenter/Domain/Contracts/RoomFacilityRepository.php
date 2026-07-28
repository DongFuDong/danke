<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Contracts;

use App\Modules\RoomCenter\Domain\Entities\RoomFacility;

interface RoomFacilityRepository
{
    public function findByCode(string $code): ?RoomFacility;

    /**
     * @param list<string> $codes
     * @return list<RoomFacility>
     */
    public function listByCodes(array $codes): array;

    public function save(RoomFacility $facility): RoomFacility;
}
