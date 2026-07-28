<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Services\CommandCorrelationService;
use App\Modules\Device\Domain\DTO\ParsedDeviceMessage;
use App\Modules\Device\Domain\Entities\CommandCorrelation;
use App\Modules\Device\Infrastructure\Repositories\InMemoryCommandCorrelationRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class CommandCorrelationServiceTest extends TestCase
{
    public function test_resolve_matches_recent_device_window_when_direct_keys_missing(): void
    {
        $repository = new InMemoryCommandCorrelationRepository();
        $repository->save(new CommandCorrelation(
            id: null,
            commandNo: 'OPEN_DOOR:501:recent',
            deviceId: 501,
            deviceSn: 'SN-501',
            recordedAt: new DateTimeImmutable('-2 minutes'),
        ));

        $service = new CommandCorrelationService(
            $repository,
            new InMemoryDeviceCommandRepository(),
        );

        $resolved = $service->resolve(new ParsedDeviceMessage(
            protocolType: 'k500',
            sourceType: 'ack',
            identityHash: sha1('k500|window'),
            receiptNo: 'receipt-window',
            deviceId: 501,
            deviceSn: 'SN-501',
            occurredAt: new DateTimeImmutable('now'),
        ));

        $this->assertSame('OPEN_DOOR:501:recent', $resolved['command_no']);
        $this->assertSame('device_sn_window', $resolved['matched_by']);
    }
}
