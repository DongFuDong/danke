<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Mqtt;

use App\Modules\Device\Domain\Contracts\MqttClientInterface;
use App\Modules\Device\Domain\DTO\MqttPublishResult;

class NullMqttClient implements MqttClientInterface
{
    public function publish(string $topic, array $payload, array $options = []): MqttPublishResult
    {
        return new MqttPublishResult(
            accepted: false,
            message: 'MQTT client is not configured.',
            payload: $payload,
            options: $options,
            errorCode: 'mqtt_client_not_configured',
        );
    }
}
