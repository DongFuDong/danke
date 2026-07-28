<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Models\DeviceReceipt as DeviceReceiptModel;
use App\Modules\Device\Domain\Contracts\DeviceReceiptRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceReceipt;
use Illuminate\Database\QueryException;

class EloquentDeviceReceiptRepository implements DeviceReceiptRepositoryInterface
{
    public function save(DeviceReceipt $receipt): DeviceReceipt
    {
        try {
            $model = DeviceReceiptModel::query()->create([
                'device_id' => $receipt->deviceId,
                'receipt_no' => $receipt->receiptNo,
                'source_type' => $receipt->sourceType,
                'identity_hash' => $receipt->identityHash,
                'command_no' => $receipt->commandNo,
                'message_id' => $receipt->messageId,
                'serial' => $receipt->serial,
                'vendor_request_no' => $receipt->vendorRequestNo,
                'device_sn' => $receipt->deviceSn,
                'raw_payload_json' => $receipt->rawPayload,
                'occurred_at' => $receipt->occurredAt,
            ]);
        } catch (QueryException $exception) {
            $existing = $this->findByIdentityHash($receipt->identityHash);
            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }

        return $this->toEntity($model);
    }

    public function findByIdentityHash(string $identityHash): ?DeviceReceipt
    {
        $model = DeviceReceiptModel::query()
            ->where('identity_hash', $identityHash)
            ->first();

        return $model?->exists ? $this->toEntity($model) : null;
    }

    public function all(): array
    {
        return array_map(
            fn (DeviceReceiptModel $model): DeviceReceipt => $this->toEntity($model),
            DeviceReceiptModel::query()->orderBy('id')->get()->all(),
        );
    }

    private function toEntity(DeviceReceiptModel $model): DeviceReceipt
    {
        return new DeviceReceipt(
            id: $model->getAttribute('id'),
            deviceId: $model->getAttribute('device_id'),
            receiptNo: $model->getAttribute('receipt_no'),
            sourceType: (string) $model->getAttribute('source_type'),
            identityHash: (string) $model->getAttribute('identity_hash'),
            commandNo: $model->getAttribute('command_no'),
            messageId: $model->getAttribute('message_id'),
            serial: $model->getAttribute('serial'),
            vendorRequestNo: $model->getAttribute('vendor_request_no'),
            deviceSn: $model->getAttribute('device_sn'),
            rawPayload: $model->getAttribute('raw_payload_json') ?? [],
            occurredAt: $model->getAttribute('occurred_at')?->toDateTimeImmutable(),
        );
    }
}
