<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Projectors;

use App\Modules\Device\Application\Services\DeviceLogService;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Entities\DeviceAlert;

class DeviceOpsLogProjector
{
    public function __construct(
        private readonly DeviceLogService $deviceLogService,
    ) {
    }

    public function projectCommandAccepted(DeviceCommandRecordDto $command): void
    {
        if ($command->deviceId === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: $command->deviceId,
            logType: 'command.accepted',
            message: 'Device command accepted by unified command center.',
            projectionKey: 'device_command:' . $command->commandNo . ':accepted',
            payload: [
                'command_no' => $command->commandNo,
                'command_type' => $command->commandType,
                'request_source' => $command->requestSource,
                'gateway_code' => $command->gatewayCode,
                'business_payload' => $command->businessPayload,
                'command_payload' => $command->commandPayload,
            ],
            context: [
                'store_id' => $command->storeId,
                'room_id' => $command->roomId,
                'order_id' => $command->orderId,
                'order_no' => $command->orderNo,
                'source_type' => 'device_command',
                'source_id' => $command->commandNo,
                'status_code' => $command->status->value,
            ],
        );
    }

    /**
     * @param array<string, mixed> $dispatchPayload
     */
    public function projectCommandDispatchResult(DeviceCommandRecordDto $command, array $dispatchPayload): void
    {
        if ($command->deviceId === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: $command->deviceId,
            logType: 'command.dispatch_result',
            message: ($dispatchPayload['accepted_by_transport'] ?? false)
                ? 'Device command accepted by transport layer.'
                : 'Device command rejected by transport layer.',
            projectionKey: 'device_command:' . $command->commandNo . ':dispatch_result:' . $command->status->value,
            payload: $dispatchPayload + [
                'command_no' => $command->commandNo,
                'failure_reason' => $command->failureReason,
            ],
            context: [
                'store_id' => $command->storeId,
                'room_id' => $command->roomId,
                'order_id' => $command->orderId,
                'order_no' => $command->orderNo,
                'source_type' => 'device_command',
                'source_id' => $command->commandNo,
                'status_code' => $command->status->value,
            ],
        );
    }

    public function projectAckReceived(?int $deviceId, ?string $commandNo, string $receiptNo): void
    {
        if ($deviceId === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: $deviceId,
            logType: 'command.ack_received',
            message: 'Device ack received and projected.',
            projectionKey: 'device_ack:' . $receiptNo,
            payload: [
                'command_no' => $commandNo,
                'receipt_no' => $receiptNo,
            ],
            context: [
                'source_type' => 'device_receipt',
                'source_id' => $receiptNo,
                'status_code' => 'ACK_SUCCESS',
            ],
        );
    }

    public function projectConnectivity(int $deviceId, string $logType, string $message, ?string $sourceType = null): void
    {
        $this->deviceLogService->append(
            deviceId: $deviceId,
            logType: $logType,
            message: $message,
            projectionKey: $logType . ':' . $deviceId . ':' . $sourceType,
            payload: [
                'device_id' => $deviceId,
                'source_type' => $sourceType,
            ],
            context: [
                'source_type' => $sourceType ?? 'device_state',
            ],
        );
    }

    public function projectTimeout(?int $deviceId, string $commandNo): void
    {
        if ($deviceId === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: $deviceId,
            logType: 'command.timeout',
            message: 'Command timeout detected by timeout scanner.',
            projectionKey: 'device_timeout:' . $commandNo,
            payload: [
                'command_no' => $commandNo,
            ],
            context: [
                'source_type' => 'device_command',
                'source_id' => $commandNo,
                'status_code' => 'TIMEOUT',
            ],
        );
    }

    /**
     * @param array<string, mixed>|null $workItem
     */
    public function projectAlertRaised(DeviceAlert $alert, ?array $workItem = null): void
    {
        if ($alert->deviceId === null) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: $alert->deviceId,
            logType: 'alert.raised',
            message: $alert->message !== '' ? $alert->message : 'Device alert raised.',
            projectionKey: 'device_alert:' . ($alert->id ?? sha1($alert->alertType->value . '|' . $alert->deviceId)),
            payload: [
                'alert_type' => $alert->alertType->value,
                'alert_level' => $alert->alertLevel->value,
                'command_no' => $alert->commandNo,
                'receipt_no' => $alert->receiptNo,
                'context' => $alert->context,
                'work_item' => $workItem,
            ],
            context: [
                'source_type' => 'device_alert',
                'source_id' => (string) ($alert->id ?? ''),
                'alert_work_item_id' => $workItem['id'] ?? null,
                'status_code' => $workItem['status'] ?? 'pending',
            ],
        );
    }

    /**
     * @param array<string, mixed> $workItem
     * @param array<string, mixed> $payload
     */
    public function projectWorkItemStatus(array $workItem, string $message, array $payload = []): void
    {
        $deviceId = isset($workItem['device_id']) ? (int) $workItem['device_id'] : 0;
        if ($deviceId <= 0) {
            return;
        }

        $this->deviceLogService->append(
            deviceId: $deviceId,
            logType: 'alert.work_item_status',
            message: $message,
            projectionKey: 'device_alert_work_item:' . $workItem['id'] . ':' . $workItem['status'],
            payload: $payload + ['work_item' => $workItem],
            context: [
                'store_id' => $workItem['store_id'] ?? null,
                'room_id' => $workItem['room_id'] ?? null,
                'alert_work_item_id' => $workItem['id'] ?? null,
                'source_type' => 'device_alert_work_item',
                'source_id' => (string) ($workItem['id'] ?? ''),
                'status_code' => (string) ($workItem['status'] ?? ''),
            ],
        );
    }

    /**
     * @param array<string, mixed> $execution
     * @param list<array<string, mixed>> $actions
     */
    public function projectSceneExecution(array $execution, array $actions): void
    {
        foreach ($actions as $action) {
            $deviceId = (int) ($action['target_device_id'] ?? 0);
            if ($deviceId <= 0 || (int) ($action['execution_id'] ?? 0) !== (int) ($execution['id'] ?? 0)) {
                continue;
            }

            $this->deviceLogService->append(
                deviceId: $deviceId,
                logType: 'scene.execution_result',
                message: 'Scene execution action projected to device logs.',
                projectionKey: sprintf(
                    'scene_execution:%s:%s:%s',
                    (string) ($execution['execution_no'] ?? 'unknown'),
                    (string) ($action['action_code'] ?? 'action'),
                    (string) $deviceId
                ),
                payload: [
                    'execution' => $execution,
                    'action' => $action,
                ],
                context: [
                    'store_id' => $execution['store_id'] ?? null,
                    'room_id' => $execution['room_id'] ?? null,
                    'order_id' => $execution['order_id'] ?? null,
                    'source_type' => 'scene_execution',
                    'source_id' => (string) ($execution['execution_no'] ?? ''),
                    'status_code' => (string) ($execution['status'] ?? ''),
                ],
            );
        }
    }
}
