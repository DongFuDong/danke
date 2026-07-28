<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

final readonly class MqttPublishResult
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $options
     */
    public function __construct(
        public bool $accepted,
        public ?string $message = null,
        public ?string $messageId = null,
        public array $payload = [],
        public array $options = [],
        public ?string $errorCode = null,
    ) {
    }
}
