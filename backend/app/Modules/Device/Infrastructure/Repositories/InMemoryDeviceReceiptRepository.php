<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceReceiptRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceReceipt;

class InMemoryDeviceReceiptRepository implements DeviceReceiptRepositoryInterface
{
    /**
     * @var array<string, DeviceReceipt>
     */
    private array $receipts = [];

    private int $nextId = 1;

    public function save(DeviceReceipt $receipt): DeviceReceipt
    {
        $persisted = new DeviceReceipt(
            id: $receipt->id ?? $this->nextId++,
            deviceId: $receipt->deviceId,
            receiptNo: $receipt->receiptNo,
            sourceType: $receipt->sourceType,
            identityHash: $receipt->identityHash,
            commandNo: $receipt->commandNo,
            messageId: $receipt->messageId,
            serial: $receipt->serial,
            vendorRequestNo: $receipt->vendorRequestNo,
            deviceSn: $receipt->deviceSn,
            rawPayload: $receipt->rawPayload,
            occurredAt: $receipt->occurredAt,
        );

        $this->receipts[$persisted->identityHash] = $persisted;

        return $persisted;
    }

    public function findByIdentityHash(string $identityHash): ?DeviceReceipt
    {
        return $this->receipts[$identityHash] ?? null;
    }

    public function all(): array
    {
        return array_values($this->receipts);
    }
}
