<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\CommandCorrelationRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\DTO\ParsedDeviceMessage;
use App\Modules\Device\Domain\Entities\CommandCorrelation;
use DateTimeImmutable;

class CommandCorrelationService
{
    private const WINDOW_SECONDS = 600;

    public function __construct(
        private readonly CommandCorrelationRepositoryInterface $repository,
        private readonly DeviceCommandRepositoryInterface $deviceCommandRepository,
    ) {
    }

    public function record(
        string $commandNo,
        ?int $deviceId = null,
        ?string $messageId = null,
        ?string $serial = null,
        ?string $vendorRequestNo = null,
        ?string $deviceSn = null,
    ): CommandCorrelation {
        return $this->repository->save(new CommandCorrelation(
            id: null,
            commandNo: $commandNo,
            deviceId: $deviceId,
            messageId: $messageId,
            serial: $serial,
            vendorRequestNo: $vendorRequestNo,
            deviceSn: $deviceSn,
            recordedAt: new DateTimeImmutable('now'),
        ));
    }

    /**
     * @return array{command_no: ?string, matched_by: ?string}
     */
    public function resolve(ParsedDeviceMessage $message): array
    {
        if ($message->commandNo !== null && $this->deviceCommandRepository->findByCommandNo($message->commandNo) !== null) {
            return [
                'command_no' => $message->commandNo,
                'matched_by' => 'command_no',
            ];
        }

        $keys = [
            'message_id' => $message->messageId,
            'serial' => $message->serial,
            'vendor_request_no' => $message->vendorRequestNo,
        ];

        foreach ($keys as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $match = $this->repository->match([$key => $value]);
            if ($match !== null) {
                return [
                    'command_no' => $match->commandNo,
                    'matched_by' => $key,
                ];
            }
        }

        $windowMatched = $this->matchRecentWindow($message);
        if ($windowMatched !== null) {
            return $windowMatched;
        }

        return [
            'command_no' => null,
            'matched_by' => null,
        ];
    }

    /**
     * @return array{command_no: string, matched_by: string}|null
     */
    private function matchRecentWindow(ParsedDeviceMessage $message): ?array
    {
        if ($message->deviceSn === null && $message->deviceId === null) {
            return null;
        }

        $occurredAt = $message->occurredAt ?? new DateTimeImmutable('now');
        $windowStart = $occurredAt->modify('-' . self::WINDOW_SECONDS . ' seconds');
        $latest = null;

        foreach ($this->repository->all() as $candidate) {
            if ($candidate->recordedAt < $windowStart) {
                continue;
            }

            if ($message->deviceSn !== null && $candidate->deviceSn !== $message->deviceSn) {
                continue;
            }

            if ($message->deviceId !== null && $candidate->deviceId !== null && $candidate->deviceId !== $message->deviceId) {
                continue;
            }

            if ($latest === null || $candidate->recordedAt > $latest->recordedAt) {
                $latest = $candidate;
            }
        }

        if ($latest === null) {
            return null;
        }

        return [
            'command_no' => $latest->commandNo,
            'matched_by' => 'device_sn_window',
        ];
    }
}
