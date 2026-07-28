<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceCommandLogRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandLogDto;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\DTO\DeviceCommandRequestDto;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Domain\Events\DeviceCommandRequested;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;
use App\Modules\Device\Infrastructure\Gateways\FakeDeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\K500DeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceRepository;
use App\Modules\Order\Domain\Events\OrderStarted;
use App\Shared\Queue\Jobs\SendDeviceCommandJob;
use InvalidArgumentException;

class DeviceCommandService
{
    public function __construct(
        private readonly DeviceCommandRepositoryInterface $commandRepository,
        private readonly DeviceCommandLogRepositoryInterface $logRepository,
        private readonly DeviceGatewayInterface $defaultGateway,
        private readonly MqttDeviceGateway $mqttGateway,
        private readonly K500DeviceGateway $k500Gateway,
        private readonly FakeDeviceGateway $fakeDeviceGateway,
        private readonly OrderStartFailureCompensationService $orderStartFailureCompensationService,
        private readonly ?EloquentDeviceBindingRepository $deviceBindingRepository = null,
        private readonly ?EloquentDeviceRepository $deviceRepository = null,
    ) {
    }

    public function requestOrderStartDevices(OrderStarted $event): DeviceCommandRecordDto
    {
        $targetDevice = $this->resolveTargetDeviceForRoom($event->roomId);

        return $this->openDoor(new DeviceCommandRequestDto(
            commandNo: sprintf('order-start:%s', $event->orderNo),
            commandType: 'OPEN_DOOR',
            requestSource: OrderStarted::class,
            idempotencyKey: sprintf('order:started:%s', $event->orderNo),
            gatewayCode: $targetDevice['gateway_code'],
            deviceId: $targetDevice['device_id'],
            gatewayId: $targetDevice['gateway_id'],
            storeId: $event->storeId,
            roomId: $event->roomId,
            orderId: $event->orderId,
            orderNo: $event->orderNo,
            businessPayload: $event->context,
            commandPayload: [
                'scene_code' => 'START_ROOM_SCENE',
            ],
        ));
    }

    public function requestFromEvent(DeviceCommandRequested $event): DeviceCommandRecordDto
    {
        $request = new DeviceCommandRequestDto(
            commandNo: $event->commandNo,
            commandType: $event->commandType,
            requestSource: $event->requestSource,
            gatewayCode: $event->context['gateway_code'] ?? null,
            deviceId: $event->deviceId,
            gatewayId: $event->gatewayId,
            roomId: $event->roomId,
            orderId: $event->orderId,
            orderNo: $event->orderNo,
            businessPayload: $event->context,
            commandPayload: $event->payload,
        );

        return match ($event->commandType) {
            'OPEN_DOOR' => $this->openDoor($request),
            'DEVICE_ON' => $this->deviceOn($request),
            'DEVICE_OFF' => $this->deviceOff($request),
            'RELAY_CONTROL' => $this->relayControl($request),
            default => throw new InvalidArgumentException(sprintf(
                'Unsupported device command type "%s".',
                $event->commandType
            )),
        };
    }

    public function openDoor(DeviceCommandRequestDto $request): DeviceCommandRecordDto
    {
        return $this->queueCommand($request, 'OPEN_DOOR');
    }

    public function createOpenDoorCommand(
        int $deviceId,
        array $businessPayload = [],
        ?string $idempotencyKey = null,
        ?int $storeId = null,
        ?int $roomId = null,
        ?int $orderId = null,
        ?string $orderNo = null,
        string $requestSource = 'device.command.center',
    ): DeviceCommandRecordDto {
        $seed = ($idempotencyKey ?? '') . json_encode($businessPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $this->openDoor(new DeviceCommandRequestDto(
            commandNo: sprintf('open_door:%d:%s', $deviceId, substr(sha1($seed), 0, 12)),
            commandType: 'OPEN_DOOR',
            requestSource: $requestSource,
            idempotencyKey: $idempotencyKey,
            deviceId: $deviceId,
            storeId: $storeId,
            roomId: $roomId,
            orderId: $orderId,
            orderNo: $orderNo,
            businessPayload: $businessPayload,
            commandPayload: [
                'retry_count' => 0,
            ],
        ));
    }

    public function deviceOn(DeviceCommandRequestDto $request): DeviceCommandRecordDto
    {
        return $this->queueCommand($request, 'DEVICE_ON');
    }

    public function deviceOff(DeviceCommandRequestDto $request): DeviceCommandRecordDto
    {
        return $this->queueCommand($request, 'DEVICE_OFF');
    }

    public function relayControl(DeviceCommandRequestDto $request): DeviceCommandRecordDto
    {
        return $this->queueCommand($request, 'RELAY_CONTROL');
    }

    public function dispatchPersistedCommand(string $commandNo): void
    {
        $command = $this->commandRepository->findByCommandNo($commandNo);

        if ($command === null) {
            return;
        }

        $sending = $this->commandRepository->updateStatus(
            $commandNo,
            DeviceCommandStatus::PENDING,
        );

        if ($sending === null) {
            return;
        }

        $this->appendLog(
            $sending,
            $command->status,
            DeviceCommandStatus::PENDING,
            'command_dispatching',
            'Device command is being dispatched.',
        );

        try {
            $gateway = $this->resolveGateway($sending->gatewayCode);

            $result = match ($sending->commandType) {
                'OPEN_DOOR' => $gateway->openDoor($sending),
                'DEVICE_ON' => $gateway->deviceOn($sending),
                'DEVICE_OFF' => $gateway->deviceOff($sending),
                'RELAY_CONTROL' => $gateway->relayControl($sending),
                default => throw new InvalidArgumentException(sprintf(
                    'Unsupported persisted command type "%s".',
                    $sending->commandType
                )),
            };

            if ($result->successful) {
                $sent = $this->commandRepository->updateStatus(
                    $commandNo,
                    DeviceCommandStatus::SENT,
                );

                if ($sent !== null) {
                    $this->appendLog(
                        $sent,
                        DeviceCommandStatus::PENDING,
                        DeviceCommandStatus::SENT,
                        'command_sent',
                        $result->message ?? 'Device command sent successfully.',
                        $result->rawPayload,
                    );
                }

                return;
            }

            $failed = $this->commandRepository->updateStatus(
                $commandNo,
                DeviceCommandStatus::FAILED,
                $result->message,
            );

            if ($failed !== null) {
                $this->appendLog(
                    $failed,
                    DeviceCommandStatus::PENDING,
                    DeviceCommandStatus::FAILED,
                    'command_failed',
                    $result->message ?? 'Device command failed to send.',
                    $result->rawPayload,
                );

                $this->orderStartFailureCompensationService->compensate(
                    $failed,
                    'device_command_send_failed',
                    [
                        'failure_message' => $result->message,
                        'gateway_code' => $failed->gatewayCode,
                    ],
                );
            }
        } catch (\Throwable $throwable) {
            $failed = $this->commandRepository->updateStatus(
                $commandNo,
                DeviceCommandStatus::FAILED,
                $throwable->getMessage(),
            );

            if ($failed !== null) {
                $this->appendLog(
                    $failed,
                    DeviceCommandStatus::PENDING,
                    DeviceCommandStatus::FAILED,
                    'command_exception',
                    $throwable->getMessage(),
                );

                $this->orderStartFailureCompensationService->compensate(
                    $failed,
                    'device_command_dispatch_exception',
                    [
                        'failure_message' => $throwable->getMessage(),
                        'exception' => $throwable::class,
                    ],
                );
            }
        }
    }

    private function queueCommand(
        DeviceCommandRequestDto $request,
        string $commandType,
    ): DeviceCommandRecordDto {
        $created = $this->commandRepository->create(
            new DeviceCommandRecordDto(
                id: null,
                commandNo: $request->commandNo,
                commandType: $commandType,
                gatewayCode: $request->gatewayCode ?? $this->defaultGateway->gatewayCode(),
                requestSource: $request->requestSource,
                status: DeviceCommandStatus::PENDING,
                idempotencyKey: $request->idempotencyKey,
                deviceId: $request->deviceId,
                gatewayId: $request->gatewayId,
                storeId: $request->storeId,
                roomId: $request->roomId,
                orderId: $request->orderId,
                orderNo: $request->orderNo,
                businessPayload: $request->businessPayload,
                commandPayload: $request->commandPayload,
            )
        );

        $this->appendLog(
            $created,
            null,
            DeviceCommandStatus::PENDING,
            'command_created',
            'Device command persisted before dispatch.',
        );

        dispatch(new SendDeviceCommandJob(
            commandNo: $created->commandNo,
            commandType: $created->commandType,
            requestSource: $created->requestSource,
            deviceId: $created->deviceId,
            gatewayId: $created->gatewayId,
            roomId: $created->roomId,
            orderId: $created->orderId,
            orderNo: $created->orderNo,
            payload: $created->commandPayload,
            context: $created->businessPayload,
        ));

        return $created;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function appendLog(
        DeviceCommandRecordDto $command,
        ?DeviceCommandStatus $fromStatus,
        DeviceCommandStatus $toStatus,
        string $logType,
        string $message,
        array $payload = [],
    ): void {
        $this->logRepository->append(new DeviceCommandLogDto(
            commandId: $command->id,
            commandNo: $command->commandNo,
            logType: $logType,
            fromStatus: $fromStatus?->value,
            toStatus: $toStatus->value,
            message: $message,
            payload: $payload,
        ));
    }

    private function resolveGateway(string $gatewayCode): DeviceGatewayInterface
    {
        return match ($gatewayCode) {
            $this->mqttGateway->gatewayCode() => $this->mqttGateway,
            $this->k500Gateway->gatewayCode() => $this->k500Gateway,
            $this->fakeDeviceGateway->gatewayCode() => $this->fakeDeviceGateway,
            default => $this->defaultGateway,
        };
    }

    /**
     * @return array{device_id:?int,gateway_id:?int,gateway_code:?string}
     */
    private function resolveTargetDeviceForRoom(?int $roomId): array
    {
        if ($roomId === null || $this->deviceBindingRepository === null || $this->deviceRepository === null) {
            return [
                'device_id' => null,
                'gateway_id' => null,
                'gateway_code' => null,
            ];
        }

        $binding = $this->deviceBindingRepository->findActiveRoomBindingByRoomId($roomId);
        if ($binding === null) {
            return [
                'device_id' => null,
                'gateway_id' => null,
                'gateway_code' => null,
            ];
        }

        $device = $this->deviceRepository->findById($binding->deviceId);

        return [
            'device_id' => $binding->deviceId,
            'gateway_id' => $device?->gatewayId,
            'gateway_code' => $device?->gatewayTypeCode->value,
        ];
    }
}
