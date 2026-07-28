<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Support\DeviceMessageParserRegistry;

class DeviceAckIngress
{
    public function __construct(
        private readonly DeviceMessageParserRegistry $parserRegistry,
        private readonly DeviceAckHandler $ackHandler,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function ingest(string $protocolType, array $payload): array
    {
        $message = $this->parserRegistry->parse($protocolType, $payload);

        return $this->ackHandler->handle($message);
    }
}
