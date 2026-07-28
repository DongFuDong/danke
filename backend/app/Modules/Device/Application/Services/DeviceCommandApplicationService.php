<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Application\Exceptions\DeviceCommandException;
use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCapabilityRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceConfigRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceGatewayRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandAcceptResult;
use App\Modules\Device\Domain\DTO\DeviceCommandContext;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\DTO\DeviceCommandRequest;
use App\Modules\Device\Domain\Entities\DeviceCapability;
use App\Modules\Device\Domain\Entities\DeviceConfig;
use App\Modules\Device\Domain\Enums\CommandStatus;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use App\Shared\Support\Lock\LockService;
use App\Shared\Support\Lock\Exceptions\LockUnavailableException;
use Throwable;

class DeviceCommandApplicationService
{
    public function __construct(
        private readonly DeviceRepositoryInterface $deviceRepository,
        private readonly DeviceGatewayRepositoryInterface $deviceGatewayRepository,
        private readonly DeviceBindingRepositoryInterface $deviceBindingRepository,
        private readonly DeviceCapabilityRepositoryInterface $deviceCapabilityRepository,
        private readonly DeviceConfigRepositoryInterface $deviceConfigRepository,
        private readonly DeviceCommandRepositoryInterface $deviceCommandRepository,
        private readonly DeviceCommandLogService $deviceCommandLogService,
        private readonly CommandDispatcher $commandDispatcher,
        private readonly IdempotencyService $idempotencyService,
        LockStoreInterface $lockStore,
        private readonly ?CommandCorrelationService $commandCorrelationService = null,
        private readonly ?DeviceOpsLogProjector $deviceOpsLogProjector = null,
    ) {
        $this->lockService = new LockService($lockStore);
    }

    private readonly LockService $lockService;

    public function dispatch(DeviceCommandRequest $request): DeviceCommandAcceptResult
    {
        $idempotencyKey = $request->idempotencyKey ?? $this->generateIdempotencyKey($request);
        $owner = 'device-command:' . $idempotencyKey;

        try {
            return $this->lockService->withLock(
                key: 'device-command-hot:' . $idempotencyKey,
                seconds: 5,
                owner: $owner,
                callback: function () use ($request, $idempotencyKey): DeviceCommandAcceptResult {
                    $existing = $this->deviceCommandRepository->findByIdempotencyKey($idempotencyKey);

                    if ($existing !== null) {
                        return new DeviceCommandAcceptResult(
                            commandNo: $existing->commandNo,
                            status: CommandStatus::from($existing->status->value),
                            accepted: true,
                            deduplicated: true,
                            deduplicatedFromCommandNo: $existing->commandNo,
                            dispatchMode: $request->dispatchMode,
                            message: 'Command request deduplicated.',
                        );
                    }

                    $idempotent = $this->idempotencyService->execute(
                        IdempotencyRequestDto::fromPayload(
                            idempotencyKey: $idempotencyKey,
                            scope: 'device_command_dispatch',
                            payload: [
                                'command_type' => $request->commandType,
                                'device_id' => $request->deviceId,
                                'request_source' => $request->requestSource,
                                'request_source_no' => $request->requestSourceNo,
                                'business_payload' => $request->businessPayload,
                            ],
                            actorType: $request->requestActorType,
                            actorId: $request->requestActorId,
                            businessType: 'device_command',
                            businessId: $request->deviceId,
                            lockSeconds: 30,
                        ),
                        function () use ($request, $idempotencyKey): IdempotencyResponseDto {
                            $context = $this->buildContext($request, $idempotencyKey);
                            $command = $this->acceptCommand($context);

                            try {
                                $dispatchResult = $this->commandDispatcher->dispatch($context);
                            } catch (Throwable $throwable) {
                                $failed = $this->deviceCommandRepository->updateStatus(
                                    $command->commandNo,
                                    DeviceCommandStatus::FAILED,
                                    $throwable->getMessage(),
                                ) ?? $command;

                                $this->deviceCommandLogService->append(
                                    commandNo: $failed->commandNo,
                                    commandId: $failed->id,
                                    logType: 'command_dispatch_exception',
                                    fromStatus: DeviceCommandStatus::PENDING->value,
                                    toStatus: DeviceCommandStatus::FAILED->value,
                                    message: $throwable->getMessage(),
                                    payload: [
                                        'exception' => get_class($throwable),
                                    ],
                                );

                                throw $throwable;
                            }

                            $this->deviceOpsLogProjector?->projectCommandAccepted($command);

                            $status = $dispatchResult->acceptedByTransport
                                ? DeviceCommandStatus::SENT
                                : DeviceCommandStatus::FAILED;

                            $updated = $this->deviceCommandRepository->updateStatus(
                                $command->commandNo,
                                $status,
                                $dispatchResult->errorMessage,
                            ) ?? $command;

                            $this->deviceCommandLogService->append(
                                commandNo: $updated->commandNo,
                                commandId: $updated->id,
                                logType: $dispatchResult->acceptedByTransport ? 'command_dispatched' : 'command_dispatch_failed',
                                fromStatus: DeviceCommandStatus::PENDING->value,
                                toStatus: $status->value,
                                message: $dispatchResult->errorMessage ?? $dispatchResult->transportStatus,
                                payload: [
                                    'adapter_dispatch' => [
                                        'transport_status' => $dispatchResult->transportStatus,
                                        'vendor_request_no' => $dispatchResult->vendorRequestNo,
                                        'message_id' => $dispatchResult->messageId,
                                        'transport_topic' => $dispatchResult->transportTopic,
                                        'transport_endpoint' => $dispatchResult->transportEndpoint,
                                        'raw_response_ref' => $dispatchResult->rawResponseRef,
                                        'error_code' => $dispatchResult->errorCode,
                                    ],
                                ],
                            );

                            if ($dispatchResult->acceptedByTransport) {
                                $this->commandCorrelationService?->record(
                                    commandNo: $updated->commandNo,
                                    deviceId: $updated->deviceId,
                                    messageId: $dispatchResult->messageId,
                                    serial: $context->device->serialNo,
                                    vendorRequestNo: $dispatchResult->vendorRequestNo,
                                    deviceSn: $context->device->serialNo ?? $context->device->externalDeviceId,
                                );
                            }

                            $this->deviceOpsLogProjector?->projectCommandDispatchResult(
                                $updated,
                                [
                                    'transport_status' => $dispatchResult->transportStatus,
                                    'vendor_request_no' => $dispatchResult->vendorRequestNo,
                                    'message_id' => $dispatchResult->messageId,
                                    'transport_topic' => $dispatchResult->transportTopic,
                                    'transport_endpoint' => $dispatchResult->transportEndpoint,
                                    'raw_response_ref' => $dispatchResult->rawResponseRef,
                                    'error_code' => $dispatchResult->errorCode,
                                    'accepted_by_transport' => $dispatchResult->acceptedByTransport,
                                ],
                            );

                            return new IdempotencyResponseDto(
                                responseCode: 200,
                                responseBody: [
                                    'command_no' => $updated->commandNo,
                                    'status' => $updated->status->value,
                                    'accepted' => $dispatchResult->acceptedByTransport,
                                    'dispatch_mode' => $request->dispatchMode,
                                ],
                            );
                        },
                    );

                    /** @var array<string, mixed> $body */
                    $body = is_array($idempotent->responseBody) ? $idempotent->responseBody : [];
                    $status = CommandStatus::from((string) ($body['status'] ?? CommandStatus::PENDING->value));

                    return new DeviceCommandAcceptResult(
                        commandNo: (string) ($body['command_no'] ?? ''),
                        status: $status,
                        accepted: (bool) ($body['accepted'] ?? true),
                        deduplicated: $idempotent->wasReplayed,
                        deduplicatedFromCommandNo: $idempotent->wasReplayed ? (string) ($body['command_no'] ?? '') : null,
                        dispatchMode: (string) ($body['dispatch_mode'] ?? $request->dispatchMode),
                        message: $idempotent->wasReplayed
                            ? 'Command request replayed from idempotent record.'
                            : 'Command accepted by command center.',
                    );
                },
            );
        } catch (LockUnavailableException) {
            throw DeviceCommandException::idempotencyBusy($idempotencyKey);
        }
    }

    private function buildContext(DeviceCommandRequest $request, string $idempotencyKey): DeviceCommandContext
    {
        $device = $this->deviceRepository->findById($request->deviceId);
        if ($device === null) {
            throw DeviceCommandException::deviceNotFound($request->deviceId);
        }

        if ($device->status !== DeviceStatus::ACTIVE) {
            throw DeviceCommandException::deviceDisabled($request->deviceId);
        }

        $bindings = $this->deviceBindingRepository->findByDeviceId($request->deviceId);
        if ($bindings === []) {
            throw DeviceCommandException::deviceNotBound($request->deviceId);
        }

        $capabilities = $this->deviceCapabilityRepository->findByDeviceId($request->deviceId);
        $this->assertCapabilityMatches($request->commandType, $request->deviceId, $capabilities, $device->deviceTypeCode->value);

        $configs = $this->deviceConfigRepository->findByDeviceId($request->deviceId);
        $resolved = $this->resolveConfigMap($configs);
        $gateway = $request->gatewayId !== null
            ? $this->deviceGatewayRepository->findById($request->gatewayId)
            : ($device->gatewayId !== null ? $this->deviceGatewayRepository->findById($device->gatewayId) : null);

        $protocolProfileCode = $device->protocolProfileCode->value;
        $protocolType = isset($resolved['protocol_type']) ? (string) $resolved['protocol_type'] : null;
        $controlPathCode = isset($resolved['control_path_code']) ? (string) $resolved['control_path_code'] : null;

        return new DeviceCommandContext(
            request: $request,
            device: $device,
            gateway: $gateway,
            capabilities: $capabilities,
            configs: $configs,
            resolvedConfig: $resolved,
            idempotencyKey: $idempotencyKey,
            commandNo: $this->generateCommandNo($request, $idempotencyKey),
            protocolProfileCode: $protocolProfileCode,
            protocolType: $protocolType,
            controlPathCode: $controlPathCode,
        );
    }

    /**
     * @param list<DeviceConfig> $configs
     * @return array<string, mixed>
     */
    private function resolveConfigMap(array $configs): array
    {
        $resolved = [];

        foreach ($configs as $config) {
            $resolved[$config->configKey] = $config->configValue['value'] ?? $config->configValue;
        }

        return $resolved;
    }

    /**
     * @param list<DeviceCapability> $capabilities
     */
    private function assertCapabilityMatches(string $commandType, int $deviceId, array $capabilities, string $fallbackTypeCode): void
    {
        $capabilityCode = $this->capabilityCode($commandType);

        foreach ($capabilities as $capability) {
            if ($capability->capabilityCode === $capabilityCode && ($capability->executable || $capability->writable)) {
                return;
            }
        }

        if ($capabilities === [] && in_array($fallbackTypeCode, ['door_lock', 'air_conditioner', 'cupboard_door', 'camera_monitor', 'gateway_k500'], true)) {
            return;
        }

        throw DeviceCommandException::capabilityMismatch($commandType, $deviceId);
    }

    private function capabilityCode(string $commandType): string
    {
        return match ($commandType) {
            'OPEN_DOOR' => 'door.open',
            'DEVICE_ON' => 'device.switch.on',
            'DEVICE_OFF' => 'device.switch.off',
            'RELAY_CONTROL' => 'relay.control',
            'AIRCON_CONTROL' => 'aircon.control',
            'CUPBOARD_OPEN' => 'cupboard.open',
            'MONITOR_SNAPSHOT' => 'monitor.snapshot',
            default => strtolower(str_replace('_', '.', $commandType)),
        };
    }

    private function acceptCommand(DeviceCommandContext $context): DeviceCommandRecordDto
    {
        $command = $this->deviceCommandRepository->create(new DeviceCommandRecordDto(
            id: null,
            commandNo: $context->commandNo,
            commandType: $context->request->commandType,
            gatewayCode: $context->gateway?->gatewayTypeCode->value ?? $context->device->gatewayTypeCode->value,
            requestSource: $context->request->requestSource,
            status: DeviceCommandStatus::PENDING,
            idempotencyKey: $context->idempotencyKey,
            deviceId: $context->device->id,
            gatewayId: $context->gateway?->id ?? $context->device->gatewayId,
            storeId: $context->request->storeId,
            roomId: $context->request->roomId,
            orderId: $context->request->orderId,
            orderNo: $context->request->requestSourceNo !== '' ? $context->request->requestSourceNo : null,
            businessPayload: $context->request->businessPayload,
            commandPayload: [
                'dispatch_mode' => $context->request->dispatchMode,
                'protocol_profile_code' => $context->protocolProfileCode,
                'protocol_type' => $context->protocolType,
                'control_path_code' => $context->controlPathCode,
            ],
        ));

        $this->deviceCommandLogService->append(
            commandNo: $command->commandNo,
            commandId: $command->id,
            logType: 'command_pending',
            fromStatus: null,
            toStatus: DeviceCommandStatus::PENDING->value,
            message: 'Command accepted into unified device command center.',
            payload: [
                'request_source' => $context->request->requestSource,
                'request_source_no' => $context->request->requestSourceNo,
                'dispatch_mode' => $context->request->dispatchMode,
            ],
        );

        return $command;
    }

    private function generateIdempotencyKey(DeviceCommandRequest $request): string
    {
        return sprintf(
            'device-command:%s:%d:%s',
            strtolower($request->commandType),
            $request->deviceId,
            sha1(json_encode([
                'request_source' => $request->requestSource,
                'request_source_no' => $request->requestSourceNo,
                'business_payload' => $request->businessPayload,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
        );
    }

    private function generateCommandNo(DeviceCommandRequest $request, string $idempotencyKey): string
    {
        $source = $request->requestSourceNo !== '' ? $request->requestSourceNo : substr(sha1($idempotencyKey), 0, 12);

        return sprintf(
            '%s:%d:%s',
            strtolower($request->commandType),
            $request->deviceId,
            $source,
        );
    }
}
