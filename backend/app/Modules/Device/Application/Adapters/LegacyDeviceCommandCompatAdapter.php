<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Adapters;

use App\Modules\Device\Application\Exceptions\DeviceCommandException;
use App\Modules\Device\Domain\DTO\DeviceCommandRequest;

class LegacyDeviceCommandCompatAdapter
{
    /**
     * @param array<string, mixed> $payload
     */
    public function fromLegacy(string $entryPoint, array $payload): DeviceCommandRequest
    {
        return match ($entryPoint) {
            '/api/device/openDoor',
            '/api/alliance/openDoor',
            '/api/v1/Cleaning/turnDevice' => $this->openDoorRequest($entryPoint, $payload),
            '/api/device/turnDevice',
            '/api/alliance/turnDevice' => $this->switchDeviceRequest($entryPoint, $payload),
            '/api/device/airconControl' => $this->airconRequest($entryPoint, $payload),
            '/api/device/cupboardOpen' => $this->cupboardRequest($entryPoint, $payload),
            default => throw DeviceCommandException::parameterInvalid(sprintf(
                'Unsupported legacy command entry point %s.',
                $entryPoint,
            )),
        };
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function openDoorRequest(string $entryPoint, array $payload): DeviceCommandRequest
    {
        $deviceId = $this->requiredInt($payload, ['device_id', 'id', 'store_device_id']);

        return new DeviceCommandRequest(
            commandType: 'OPEN_DOOR',
            deviceId: $deviceId,
            requestSource: 'LEGACY_COMPAT_API',
            requestSourceNo: (string) ($payload['order_no'] ?? $payload['request_no'] ?? $entryPoint),
            requestActorType: 'legacy',
            requestActorId: isset($payload['uid']) && is_numeric($payload['uid']) ? (int) $payload['uid'] : null,
            storeId: isset($payload['store_id']) && is_numeric($payload['store_id']) ? (int) $payload['store_id'] : null,
            roomId: isset($payload['carport_id']) && is_numeric($payload['carport_id']) ? (int) $payload['carport_id'] : null,
            orderId: isset($payload['order_id']) && is_numeric($payload['order_id']) ? (int) $payload['order_id'] : null,
            dispatchMode: 'SYNC_TRY',
            businessPayload: [
                'door_number' => (int) ($payload['door_number'] ?? 1),
                'duration' => (int) ($payload['duration'] ?? 1),
                'legacy_entry_point' => $entryPoint,
            ],
            idempotencyKey: isset($payload['idempotency_key']) ? (string) $payload['idempotency_key'] : null,
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function switchDeviceRequest(string $entryPoint, array $payload): DeviceCommandRequest
    {
        $deviceId = $this->requiredInt($payload, ['device_id', 'id', 'store_device_id']);
        $isOpen = (int) ($payload['isOpen'] ?? $payload['is_open'] ?? 1);

        return new DeviceCommandRequest(
            commandType: $isOpen === 1 ? 'DEVICE_ON' : 'DEVICE_OFF',
            deviceId: $deviceId,
            requestSource: 'LEGACY_COMPAT_API',
            requestSourceNo: (string) ($payload['order_no'] ?? $payload['request_no'] ?? $entryPoint),
            requestActorType: 'legacy',
            requestActorId: isset($payload['uid']) && is_numeric($payload['uid']) ? (int) $payload['uid'] : null,
            storeId: isset($payload['store_id']) && is_numeric($payload['store_id']) ? (int) $payload['store_id'] : null,
            roomId: isset($payload['carport_id']) && is_numeric($payload['carport_id']) ? (int) $payload['carport_id'] : null,
            orderId: isset($payload['order_id']) && is_numeric($payload['order_id']) ? (int) $payload['order_id'] : null,
            dispatchMode: 'SYNC_TRY',
            businessPayload: [
                'duration' => (int) ($payload['duration'] ?? 1),
                'channel_no' => (int) ($payload['channel_no'] ?? 1),
                'legacy_entry_point' => $entryPoint,
            ],
            idempotencyKey: isset($payload['idempotency_key']) ? (string) $payload['idempotency_key'] : null,
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function airconRequest(string $entryPoint, array $payload): DeviceCommandRequest
    {
        $deviceId = $this->requiredInt($payload, ['device_id', 'id', 'store_device_id']);

        return new DeviceCommandRequest(
            commandType: 'AIRCON_CONTROL',
            deviceId: $deviceId,
            requestSource: 'LEGACY_COMPAT_API',
            requestSourceNo: (string) ($payload['order_no'] ?? $payload['request_no'] ?? $entryPoint),
            requestActorType: 'legacy',
            requestActorId: isset($payload['uid']) && is_numeric($payload['uid']) ? (int) $payload['uid'] : null,
            storeId: isset($payload['store_id']) && is_numeric($payload['store_id']) ? (int) $payload['store_id'] : null,
            roomId: isset($payload['carport_id']) && is_numeric($payload['carport_id']) ? (int) $payload['carport_id'] : null,
            orderId: isset($payload['order_id']) && is_numeric($payload['order_id']) ? (int) $payload['order_id'] : null,
            dispatchMode: 'SYNC_TRY',
            businessPayload: [
                'temp' => $this->requiredInt($payload, ['temp']),
                'mode' => (string) ($payload['mode'] ?? 'cool'),
                'fan_speed' => (string) ($payload['fan_speed'] ?? 'auto'),
                'legacy_entry_point' => $entryPoint,
            ],
            idempotencyKey: isset($payload['idempotency_key']) ? (string) $payload['idempotency_key'] : null,
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function cupboardRequest(string $entryPoint, array $payload): DeviceCommandRequest
    {
        $deviceId = $this->requiredInt($payload, ['device_id', 'id', 'cupboard_device_id']);

        return new DeviceCommandRequest(
            commandType: 'CUPBOARD_OPEN',
            deviceId: $deviceId,
            requestSource: 'LEGACY_COMPAT_API',
            requestSourceNo: (string) ($payload['order_no'] ?? $payload['request_no'] ?? $entryPoint),
            requestActorType: 'legacy',
            requestActorId: isset($payload['uid']) && is_numeric($payload['uid']) ? (int) $payload['uid'] : null,
            storeId: isset($payload['store_id']) && is_numeric($payload['store_id']) ? (int) $payload['store_id'] : null,
            roomId: isset($payload['carport_id']) && is_numeric($payload['carport_id']) ? (int) $payload['carport_id'] : null,
            orderId: isset($payload['order_id']) && is_numeric($payload['order_id']) ? (int) $payload['order_id'] : null,
            dispatchMode: 'SYNC_TRY',
            businessPayload: [
                'channel_no' => $this->requiredInt($payload, ['channel_no', 'box_no']),
                'duration' => (int) ($payload['duration'] ?? 1),
                'legacy_entry_point' => $entryPoint,
            ],
            idempotencyKey: isset($payload['idempotency_key']) ? (string) $payload['idempotency_key'] : null,
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @param list<string> $keys
     */
    private function requiredInt(array $payload, array $keys): int
    {
        foreach ($keys as $key) {
            $value = $payload[$key] ?? null;

            if (is_numeric($value)) {
                return (int) $value;
            }
        }

        throw DeviceCommandException::parameterInvalid(sprintf(
            'Missing required legacy parameter: %s.',
            implode('/', $keys),
        ));
    }
}
