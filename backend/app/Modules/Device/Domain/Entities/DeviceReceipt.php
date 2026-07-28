<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use DateTimeImmutable;

final readonly class DeviceReceipt
{
    /**
     * @param array<string, mixed> $rawPayload
     */
    public function __construct(
        public ?int $id,
        public ?int $deviceId,
        public ?string $receiptNo,
        public string $sourceType,
        public string $identityHash,
        public ?string $commandNo = null,
        public ?string $messageId = null,
        public ?string $serial = null,
        public ?string $vendorRequestNo = null,
        public ?string $deviceSn = null,
        public array $rawPayload = [],
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
