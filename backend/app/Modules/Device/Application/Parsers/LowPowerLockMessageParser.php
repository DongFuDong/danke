<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Parsers;

use App\Modules\Device\Domain\Contracts\DeviceMessageParserInterface;
use App\Modules\Device\Domain\DTO\ParsedDeviceMessage;
use DateTimeImmutable;

class LowPowerLockMessageParser implements DeviceMessageParserInterface
{
    public function protocolType(): string
    {
        return 'low_power_lock';
    }

    public function supports(string $protocolType, array $payload): bool
    {
        return $protocolType === $this->protocolType();
    }

    public function parse(array $payload): ParsedDeviceMessage
    {
        $messageId = isset($payload['msg_id']) ? (string) $payload['msg_id'] : null;
        $receiptNo = (string) ($payload['receipt_no'] ?? $messageId ?? sha1(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)));

        return new ParsedDeviceMessage(
            protocolType: $this->protocolType(),
            sourceType: (string) ($payload['source_type'] ?? 'ack'),
            identityHash: sha1($this->protocolType() . '|' . $receiptNo),
            receiptNo: $receiptNo,
            commandNo: isset($payload['command_no']) ? (string) $payload['command_no'] : null,
            messageId: $messageId,
            serial: isset($payload['serial']) ? (string) $payload['serial'] : null,
            vendorRequestNo: isset($payload['vendor_request_no']) ? (string) $payload['vendor_request_no'] : null,
            deviceSn: isset($payload['device_sn']) ? (string) $payload['device_sn'] : null,
            deviceId: isset($payload['device_id']) && is_numeric($payload['device_id']) ? (int) $payload['device_id'] : null,
            payload: $payload,
            statePayload: [
                'online_status' => $payload['online_status'] ?? null,
                'switch_status' => $payload['switch_status'] ?? null,
                'state_confidence' => 'medium',
            ],
            occurredAt: isset($payload['occurred_at']) && is_string($payload['occurred_at'])
                ? new DateTimeImmutable($payload['occurred_at'])
                : new DateTimeImmutable('now'),
        );
    }
}
