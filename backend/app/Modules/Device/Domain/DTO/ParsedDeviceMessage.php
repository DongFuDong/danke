<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

use DateTimeImmutable;

final readonly class ParsedDeviceMessage
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $statePayload
     */
    public function __construct(
        public string $protocolType,
        public string $sourceType,
        public string $identityHash,
        public ?string $receiptNo = null,
        public ?string $commandNo = null,
        public ?string $messageId = null,
        public ?string $serial = null,
        public ?string $vendorRequestNo = null,
        public ?string $deviceSn = null,
        public ?int $deviceId = null,
        public array $payload = [],
        public array $statePayload = [],
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
