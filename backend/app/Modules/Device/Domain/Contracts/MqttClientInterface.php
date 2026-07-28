<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\DTO\MqttPublishResult;

interface MqttClientInterface
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $options
     */
    public function publish(string $topic, array $payload, array $options = []): MqttPublishResult;
}
