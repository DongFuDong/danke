<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceGatewayRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceGateway;

class InMemoryDeviceGatewayRepository implements DeviceGatewayRepositoryInterface
{
    /**
     * @var array<int, DeviceGateway>
     */
    private array $gateways = [];

    private int $nextId = 1;

    public function upsert(DeviceGateway $gateway): DeviceGateway
    {
        $existing = $gateway->id !== null
            ? $this->findById($gateway->id)
            : $this->findByGatewayNo($gateway->gatewayNo);

        $persisted = new DeviceGateway(
            id: $existing?->id ?? $gateway->id ?? $this->nextId++,
            gatewayNo: $gateway->gatewayNo,
            name: $gateway->name,
            gatewayType: $gateway->gatewayType,
            gatewayTypeCode: $gateway->gatewayTypeCode,
            status: $gateway->status,
            protocolProfileCode: $gateway->protocolProfileCode,
            externalGatewayId: $gateway->externalGatewayId,
            metadata: $gateway->metadata,
        );

        $this->gateways[$persisted->id ?? 0] = $persisted;

        return $persisted;
    }

    public function findById(int $id): ?DeviceGateway
    {
        return $this->gateways[$id] ?? null;
    }

    public function findByGatewayNo(string $gatewayNo): ?DeviceGateway
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->gatewayNo === $gatewayNo) {
                return $gateway;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_values($this->gateways);
    }
}
