<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Gateways;

use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\DTO\DeviceGatewayResultDto;

interface DeviceGatewayInterface
{
    public function gatewayCode(): string;

    public function openDoor(DeviceCommandRecordDto $command): DeviceGatewayResultDto;

    public function deviceOn(DeviceCommandRecordDto $command): DeviceGatewayResultDto;

    public function deviceOff(DeviceCommandRecordDto $command): DeviceGatewayResultDto;

    public function relayControl(DeviceCommandRecordDto $command): DeviceGatewayResultDto;
}
