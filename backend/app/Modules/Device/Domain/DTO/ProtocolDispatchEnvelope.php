<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

final readonly class ProtocolDispatchEnvelope
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $transportOptions
     */
    public function __construct(
        public string $adapterCode,
        public string $commandNo,
        public string $commandType,
        public array $payload,
        public array $transportOptions = [],
    ) {
    }
}
