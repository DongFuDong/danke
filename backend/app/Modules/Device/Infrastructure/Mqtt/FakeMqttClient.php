<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Mqtt;

use App\Modules\Device\Domain\Contracts\MqttClientInterface;
use App\Modules\Device\Domain\DTO\MqttPublishResult;

class FakeMqttClient implements MqttClientInterface
{
    /**
     * @var list<array{topic:string,payload:array<string,mixed>,options:array<string,mixed>}>
     */
    private array $publishedMessages = [];

    public function __construct(
        private readonly bool $shouldFail = false,
        private readonly string $failureMessage = 'Fake MQTT publish failed.',
    ) {
    }

    public function publish(string $topic, array $payload, array $options = []): MqttPublishResult
    {
        $this->publishedMessages[] = [
            'topic' => $topic,
            'payload' => $payload,
            'options' => $options,
        ];

        if ($this->shouldFail) {
            return new MqttPublishResult(
                accepted: false,
                message: $this->failureMessage,
                payload: $payload,
                options: $options,
                errorCode: 'fake_mqtt_publish_failed',
            );
        }

        return new MqttPublishResult(
            accepted: true,
            message: 'Fake MQTT publish accepted.',
            messageId: 'fake-mqtt-' . substr(sha1($topic . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)), 0, 16),
            payload: $payload,
            options: $options,
        );
    }

    /**
     * @return list<array{topic:string,payload:array<string,mixed>,options:array<string,mixed>}>
     */
    public function publishedMessages(): array
    {
        return $this->publishedMessages;
    }
}
