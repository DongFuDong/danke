<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceGateway;

interface DeviceGatewayRepositoryInterface
{
    public function upsert(DeviceGateway $gateway): DeviceGateway;

    public function findById(int $id): ?DeviceGateway;

    public function findByGatewayNo(string $gatewayNo): ?DeviceGateway;

    /**
     * @return list<DeviceGateway>
     */
    public function all(): array;
}
