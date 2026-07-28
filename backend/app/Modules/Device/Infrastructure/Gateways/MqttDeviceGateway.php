<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Gateways;

use App\Modules\Device\Domain\Contracts\MqttClientInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\DTO\DeviceGatewayResultDto;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;

class MqttDeviceGateway implements DeviceGatewayInterface
{
    public function __construct(
        private readonly MqttClientInterface $mqttClient,
    ) {
    }

    public function gatewayCode(): string
    {
        return 'mqtt';
    }

    public function openDoor(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->publishCommand($command, 'open_door');
    }

    public function deviceOn(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->publishCommand($command, 'device_on');
    }

    public function deviceOff(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->publishCommand($command, 'device_off');
    }

    public function relayControl(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->publishCommand($command, 'relay_control');
    }

    private function publishCommand(DeviceCommandRecordDto $command, string $action): DeviceGatewayResultDto
    {
        $topic = sprintf('devices/%s/%s', $command->deviceId ?? 'unknown', $action);
        $payload = [
            'command_no' => $command->commandNo,
            'command_type' => $command->commandType,
            'device_id' => $command->deviceId,
            'gateway_id' => $command->gatewayId,
            'store_id' => $command->storeId,
            'room_id' => $command->roomId,
            'order_id' => $command->orderId,
            'order_no' => $command->orderNo,
            'business_payload' => $command->businessPayload,
            'command_payload' => $command->commandPayload,
        ];
        $result = $this->mqttClient->publish($topic, $payload, [
            'qos' => 1,
            'retain' => false,
        ]);

        return new DeviceGatewayResultDto(
            successful: $result->accepted,
            gatewayCode: $this->gatewayCode(),
            message: $result->message,
            externalMessageId: $result->messageId,
            rawPayload: [
                'topic' => $topic,
                'payload' => $payload,
                'options' => $result->options,
                'error_code' => $result->errorCode,
            ],
        );
    }
}
