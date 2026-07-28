<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Parsers;

use App\Modules\Device\Domain\Contracts\DeviceMessageParserInterface;
use App\Modules\Device\Domain\DTO\ParsedDeviceMessage;
use DateTimeImmutable;

class K500MessageParser implements DeviceMessageParserInterface
{
    public function protocolType(): string
    {
        return 'k500';
    }

    public function supports(string $protocolType, array $payload): bool
    {
        return $protocolType === $this->protocolType();
    }

    public function parse(array $payload): ParsedDeviceMessage
    {
        $sourceType = (string) ($payload['source_type'] ?? 'ack');
        $messageId = isset($payload['msg_id']) ? (string) $payload['msg_id'] : (isset($payload['message_id']) ? (string) $payload['message_id'] : null);
        $receiptNo = (string) ($payload['receipt_no'] ?? $messageId ?? sha1(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)));
        $deviceSn = isset($payload['device_sn']) ? (string) $payload['device_sn'] : null;

        return new ParsedDeviceMessage(
            protocolType: $this->protocolType(),
            sourceType: $sourceType,
            identityHash: $this->identityHash($this->protocolType(), $payload, $receiptNo),
            receiptNo: $receiptNo,
            commandNo: isset($payload['command_no']) ? (string) $payload['command_no'] : null,
            messageId: $messageId,
            serial: isset($payload['serial']) ? (string) $payload['serial'] : null,
            vendorRequestNo: isset($payload['vendor_request_no']) ? (string) $payload['vendor_request_no'] : null,
            deviceSn: $deviceSn,
            deviceId: isset($payload['device_id']) && is_numeric($payload['device_id']) ? (int) $payload['device_id'] : null,
            payload: $payload,
            statePayload: [
                'device_sn' => $deviceSn,
                'online_status' => $sourceType === 'heartbeat' ? 'online' : ($payload['online_status'] ?? null),
                'switch_status' => $payload['switch_status'] ?? $payload['on_off'] ?? null,
                'state_confidence' => $sourceType === 'heartbeat' ? 'high' : 'medium',
            ],
            occurredAt: isset($payload['occurred_at']) && is_string($payload['occurred_at'])
                ? new DateTimeImmutable($payload['occurred_at'])
                : new DateTimeImmutable('now'),
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function identityHash(string $protocolType, array $payload, string $fallback): string
    {
        $seed = $payload['receipt_no'] ?? $payload['msg_id'] ?? $payload['message_id'] ?? $payload['serial'] ?? $fallback;

        return sha1($protocolType . '|' . (string) $seed);
    }
}
