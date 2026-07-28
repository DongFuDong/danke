<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Gateways;

use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\DTO\DeviceGatewayResultDto;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;

class K500DeviceGateway implements DeviceGatewayInterface
{
    public function gatewayCode(): string
    {
        return 'k500';
    }

    public function openDoor(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->placeholderResult('K500 openDoor placeholder only.');
    }

    public function deviceOn(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->placeholderResult('K500 deviceOn placeholder only.');
    }

    public function deviceOff(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->placeholderResult('K500 deviceOff placeholder only.');
    }

    public function relayControl(DeviceCommandRecordDto $command): DeviceGatewayResultDto
    {
        return $this->placeholderResult('K500 relayControl placeholder only.');
    }

    private function placeholderResult(string $message): DeviceGatewayResultDto
    {
        return new DeviceGatewayResultDto(
            successful: false,
            gatewayCode: $this->gatewayCode(),
            message: $message,
        );
    }
}
