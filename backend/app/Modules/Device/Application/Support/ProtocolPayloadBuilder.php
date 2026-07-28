<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Support;

use App\Modules\Device\Application\Exceptions\DeviceCommandException;
use App\Modules\Device\Domain\DTO\DeviceCommandContext;

class ProtocolPayloadBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(DeviceCommandContext $context): array
    {
        $payload = [
            'command_no' => $context->commandNo,
            'command_type' => $context->request->commandType,
            'device_id' => $context->device->id,
            'device_no' => $context->device->deviceNo,
            'gateway_id' => $context->gateway?->id ?? $context->device->gatewayId,
            'gateway_device_id' => $context->device->gatewayDeviceId,
            'protocol_profile_code' => $context->protocolProfileCode,
            'protocol_type' => $context->protocolType,
            'control_path_code' => $context->controlPathCode,
            'business_payload' => $context->request->businessPayload,
            'transport' => [
                'dispatch_mode' => $context->request->dispatchMode,
            ],
        ];

        return match ($context->request->commandType) {
            'OPEN_DOOR' => $payload + [
                'door_number' => (int) ($context->request->businessPayload['door_number'] ?? 1),
                'duration' => (int) ($context->request->businessPayload['duration'] ?? 1),
            ],
            'DEVICE_ON' => $payload + [
                'duration' => $this->requiredInt($context, 'duration'),
                'channel_no' => (int) ($context->request->businessPayload['channel_no'] ?? 1),
            ],
            'DEVICE_OFF' => $payload + [
                'channel_no' => (int) ($context->request->businessPayload['channel_no'] ?? 1),
            ],
            'RELAY_CONTROL' => $payload + [
                'channel_no' => $this->requiredInt($context, 'channel_no'),
                'switch_status' => (string) ($context->request->businessPayload['switch_status'] ?? 'on'),
            ],
            'AIRCON_CONTROL' => $payload + [
                'temp' => $this->requiredInt($context, 'temp'),
                'mode' => (string) ($context->request->businessPayload['mode'] ?? 'cool'),
                'fan_speed' => (string) ($context->request->businessPayload['fan_speed'] ?? 'auto'),
            ],
            'CUPBOARD_OPEN' => $payload + [
                'channel_no' => $this->requiredInt($context, 'channel_no'),
                'duration' => (int) ($context->request->businessPayload['duration'] ?? 1),
            ],
            'MONITOR_SNAPSHOT' => $payload + [
                'snapshot_reason' => (string) ($context->request->businessPayload['snapshot_reason'] ?? 'manual'),
            ],
            default => $payload,
        };
    }

    private function requiredInt(DeviceCommandContext $context, string $field): int
    {
        $value = $context->request->businessPayload[$field] ?? null;

        if (! is_numeric($value)) {
            throw DeviceCommandException::parameterInvalid(sprintf(
                'Missing or invalid %s for command %s.',
                $field,
                $context->request->commandType,
            ));
        }

        return (int) $value;
    }
}
