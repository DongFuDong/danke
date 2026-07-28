<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceCapabilityRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceGatewayRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceCapability;
use App\Modules\Device\Domain\Entities\DeviceGateway;
use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayType;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;

class DeviceRegistryService
{
    public function __construct(
        private readonly DeviceRepositoryInterface $deviceRepository,
        private readonly DeviceGatewayRepositoryInterface $deviceGatewayRepository,
        private readonly DeviceCapabilityRepositoryInterface $deviceCapabilityRepository,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function registerDevice(array $payload): array
    {
        $device = $this->deviceRepository->upsert(new Device(
            id: $this->intOrNull($payload['id'] ?? null),
            deviceNo: $this->stringOrDefault($payload['device_no'] ?? null, 'device-' . uniqid()),
            name: $this->stringOrDefault($payload['name'] ?? null, 'Unnamed Device'),
            deviceKind: $this->deviceKind($payload['device_kind'] ?? null),
            deviceType: $this->deviceType($payload['device_type'] ?? null),
            deviceTypeCode: $this->deviceTypeCode($payload['device_type_code'] ?? null),
            status: $this->deviceStatus($payload['status'] ?? null),
            gatewayTypeCode: $this->gatewayTypeCode($payload['gateway_type_code'] ?? null),
            protocolProfileCode: $this->protocolProfileCode($payload['protocol_profile_code'] ?? null),
            gatewayId: $this->intOrNull($payload['gateway_id'] ?? null),
            gatewayDeviceId: $this->intOrNull($payload['gateway_device_id'] ?? null),
            serialNo: $this->nullableString($payload['serial_no'] ?? null),
            externalDeviceId: $this->nullableString($payload['external_device_id'] ?? null),
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            storeId: $this->intOrNull($payload['store_id'] ?? null),
            deviceProtocolId: $this->intOrNull($payload['device_protocol_id'] ?? null),
            onlineStatus: $this->onlineStatus($payload['online_status'] ?? null),
        ));

        $capabilities = [];
        foreach ((array) ($payload['capabilities'] ?? []) as $capability) {
            if (! is_array($capability)) {
                continue;
            }

            $capabilities[] = new DeviceCapability(
                id: $this->intOrNull($capability['id'] ?? null),
                deviceId: $device->id ?? 0,
                capabilityCode: $this->stringOrDefault($capability['capability_code'] ?? null, 'unknown'),
                readable: (bool) ($capability['readable'] ?? true),
                writable: (bool) ($capability['writable'] ?? false),
                executable: (bool) ($capability['executable'] ?? false),
                metadata: is_array($capability['metadata'] ?? null) ? $capability['metadata'] : [],
            );
        }

        $persistedCapabilities = $capabilities === []
            ? []
            : $this->deviceCapabilityRepository->replaceForDevice($device->id ?? 0, $capabilities);

        return [
            'module' => 'Device',
            'surface' => 'device_registry',
            'status' => 'accepted',
            'device' => $device->toArray(),
            'capabilities' => array_map(
                static fn (DeviceCapability $capability): array => $capability->toArray(),
                $persistedCapabilities
            ),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function registerGateway(array $payload): array
    {
        $gateway = $this->deviceGatewayRepository->upsert(new DeviceGateway(
            id: $this->intOrNull($payload['id'] ?? null),
            gatewayNo: $this->stringOrDefault($payload['gateway_no'] ?? null, 'gateway-' . uniqid()),
            name: $this->stringOrDefault($payload['name'] ?? null, 'Unnamed Gateway'),
            gatewayType: $this->gatewayType($payload['gateway_type'] ?? null),
            gatewayTypeCode: $this->gatewayTypeCode($payload['gateway_type_code'] ?? null),
            status: $this->deviceStatus($payload['status'] ?? null),
            protocolProfileCode: $this->protocolProfileCode($payload['protocol_profile_code'] ?? null),
            externalGatewayId: $this->nullableString($payload['external_gateway_id'] ?? null),
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
        ));

        return [
            'module' => 'Device',
            'surface' => 'device_gateway_registry',
            'status' => 'accepted',
            'gateway' => $gateway->toArray(),
        ];
    }

    private function deviceKind(mixed $value): DeviceKind
    {
        return is_string($value) && DeviceKind::tryFrom($value) !== null
            ? DeviceKind::from($value)
            : DeviceKind::UNKNOWN;
    }

    private function deviceType(mixed $value): DeviceType
    {
        return is_string($value) && DeviceType::tryFrom($value) !== null
            ? DeviceType::from($value)
            : DeviceType::UNKNOWN;
    }

    private function deviceTypeCode(mixed $value): DeviceTypeCode
    {
        return is_string($value) && DeviceTypeCode::tryFrom($value) !== null
            ? DeviceTypeCode::from($value)
            : DeviceTypeCode::UNKNOWN;
    }

    private function deviceStatus(mixed $value): DeviceStatus
    {
        return is_string($value) && DeviceStatus::tryFrom($value) !== null
            ? DeviceStatus::from($value)
            : DeviceStatus::ACTIVE;
    }

    private function gatewayType(mixed $value): GatewayType
    {
        return is_string($value) && GatewayType::tryFrom($value) !== null
            ? GatewayType::from($value)
            : GatewayType::NONE;
    }

    private function gatewayTypeCode(mixed $value): GatewayTypeCode
    {
        return is_string($value) && GatewayTypeCode::tryFrom($value) !== null
            ? GatewayTypeCode::from($value)
            : GatewayTypeCode::NONE;
    }

    private function protocolProfileCode(mixed $value): ProtocolProfileCode
    {
        return is_string($value) && ProtocolProfileCode::tryFrom($value) !== null
            ? ProtocolProfileCode::from($value)
            : ProtocolProfileCode::NONE;
    }

    private function onlineStatus(mixed $value): OnlineStatus
    {
        return is_string($value) && OnlineStatus::tryFrom($value) !== null
            ? OnlineStatus::from($value)
            : OnlineStatus::UNKNOWN;
    }

    private function intOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    private function stringOrDefault(mixed $value, string $default): string
    {
        return $this->nullableString($value) ?? $default;
    }
}
