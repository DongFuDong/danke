<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Gateways;

use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\DTO\DeviceGatewayResultDto;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;

class FakeDeviceGateway implements DeviceGatewayInterface
{
    public function __construct(
        private readonly bool $shouldFail = false,
        private readonly string $failureMessage = 'Simulated device failure.',
    ) {
    }

    public function gatewayCode(): string
    {
        return 'fake_device';
    }

    public function openDoor(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->result('open-door');
    }

    public function deviceOn(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->result('device-on');
    }

    public function deviceOff(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->result('device-off');
    }

    public function relayControl(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->result('relay-control');
    }

    private function result(string $action): DeviceGatewayResultDto
    {
        if ($this->shouldFail) {
            return new DeviceGatewayResultDto(
                successful: false,
                gatewayCode: $this->gatewayCode(),
                message: $this->failureMessage,
                rawPayload: [
                    'mode' => 'fake',
                    'action' => $action,
                ],
            );
        }

        return new DeviceGatewayResultDto(
            successful: true,
            gatewayCode: $this->gatewayCode(),
            message: 'Fake device command accepted.',
            externalMessageId: sprintf('fake-msg-%s', $action),
            rawPayload: [
                'mode' => 'fake',
                'action' => $action,
            ],
        );
    }
}
