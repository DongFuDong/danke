<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\DTO\ParsedDeviceMessage;

interface DeviceMessageParserInterface
{
    public function protocolType(): string;

    /**
     * @param array<string, mixed> $payload
     */
    public function supports(string $protocolType, array $payload): bool;

    /**
     * @param array<string, mixed> $payload
     */
    public function parse(array $payload): ParsedDeviceMessage;
}
