<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Projectors\DeviceStateProjector;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\DTO\ParsedDeviceMessage;
use App\Modules\Device\Domain\Entities\DeviceReceipt;
use App\Modules\Device\Domain\Enums\DeviceAlertLevel;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Domain\Events\DeviceAckReceived;
use DateTimeImmutable;

class DeviceAckHandler
{
    public function __construct(
        private readonly ReceiptDedupService $receiptDedupService,
        private readonly CommandCorrelationService $commandCorrelationService,
        private readonly DeviceCommandRepositoryInterface $deviceCommandRepository,
        private readonly DeviceCommandLogService $deviceCommandLogService,
        private readonly DeviceStateProjector $deviceStateProjector,
        private readonly DeviceAlertService $deviceAlertService,
        private readonly OrderStartFailureCompensationService $orderStartFailureCompensationService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(ParsedDeviceMessage $message): array
    {
        if ($this->receiptDedupService->isDuplicate($message->identityHash)) {
            return [
                'module' => 'Device',
                'surface' => 'device_ack_handler',
                'status' => 'duplicate',
                'receipt_no' => $message->receiptNo,
            ];
        }

        $resolved = $this->commandCorrelationService->resolve($message);
        $commandNo = $resolved['command_no'];

        $this->receiptDedupService->save(new DeviceReceipt(
            id: null,
            deviceId: $message->deviceId,
            receiptNo: $message->receiptNo,
            sourceType: $message->sourceType,
            identityHash: $message->identityHash,
            commandNo: $commandNo,
            messageId: $message->messageId,
            serial: $message->serial,
            vendorRequestNo: $message->vendorRequestNo,
            deviceSn: $message->deviceSn,
            rawPayload: $message->payload,
            occurredAt: $message->occurredAt ?? new DateTimeImmutable('now'),
        ));

        if ($commandNo === null) {
            $this->deviceAlertService->raise(
                alertType: DeviceAlertType::RECEIPT_UNMATCHED,
                alertLevel: DeviceAlertLevel::WARNING,
                message: 'Device receipt could not be matched to a command.',
                deviceId: $message->deviceId,
                receiptNo: $message->receiptNo,
                context: [
                    'protocol_type' => $message->protocolType,
                    'message_id' => $message->messageId,
                    'serial' => $message->serial,
                    'vendor_request_no' => $message->vendorRequestNo,
                    'device_sn' => $message->deviceSn,
                ],
            );
        } else {
            $ackFailed = $this->isAckFailed($message);
            $targetStatus = $ackFailed ? DeviceCommandStatus::FAILED : DeviceCommandStatus::ACKED;
            $updated = $this->deviceCommandRepository->updateStatus(
                $commandNo,
                $targetStatus,
                $ackFailed ? 'Ack explicitly reported failure.' : null,
            );

            if ($updated !== null) {
                $this->deviceCommandLogService->append(
                    commandNo: $updated->commandNo,
                    commandId: $updated->id,
                    logType: 'command_ack_received',
                    fromStatus: DeviceCommandStatus::SENT->value,
                    toStatus: $targetStatus->value,
                    message: $ackFailed ? 'Command ack reported failure.' : 'Command ack received.',
                    payload: [
                        'receipt_no' => $message->receiptNo,
                        'matched_by' => $resolved['matched_by'],
                    ],
                );
            }

            if ($ackFailed) {
                $this->deviceAlertService->raise(
                    alertType: DeviceAlertType::COMMAND_ACK_FAILED,
                    alertLevel: DeviceAlertLevel::ERROR,
                    message: 'Device command ack reported failure.',
                    deviceId: $message->deviceId,
                    commandNo: $commandNo,
                    receiptNo: $message->receiptNo,
                    context: [
                        'protocol_type' => $message->protocolType,
                    ],
                );

                if ($updated !== null) {
                    $this->orderStartFailureCompensationService->compensate(
                        $updated,
                        'device_ack_failed',
                        [
                            'receipt_no' => $message->receiptNo,
                            'protocol_type' => $message->protocolType,
                        ],
                    );
                }
            }

            event(new DeviceAckReceived(
                deviceId: $message->deviceId,
                commandNo: $commandNo,
                receiptNo: $message->receiptNo ?? 'receipt',
            ));
        }

        $projection = $this->deviceStateProjector->project([
            'device_id' => $message->deviceId,
            'source_type' => $message->sourceType,
            'receipt_id' => $message->receiptNo,
            'event_id' => $message->receiptNo ?? $message->messageId,
            'payload' => $message->payload,
        ] + $message->statePayload + [
            'last_command_no' => $commandNo,
            'last_receipt_no' => $message->receiptNo,
        ]);

        return [
            'module' => 'Device',
            'surface' => 'device_ack_handler',
            'status' => 'handled',
            'receipt_no' => $message->receiptNo,
            'command_no' => $commandNo,
            'projection' => $projection,
        ];
    }

    private function isAckFailed(ParsedDeviceMessage $message): bool
    {
        $status = strtolower(trim((string) ($message->payload['ack_status'] ?? $message->payload['result'] ?? '')));

        return in_array($status, ['failed', 'fail', 'error', 'timeout'], true);
    }
}
