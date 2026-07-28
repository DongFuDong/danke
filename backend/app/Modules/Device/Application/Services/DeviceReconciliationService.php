<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Models\DeviceAlertWorkItem;
use App\Models\DeviceCommand;
use App\Models\DeviceReconciliationItem;
use App\Models\DeviceReconciliationRun;
use App\Models\DeviceStateSnapshot;
use DateTimeImmutable;
use Illuminate\Container\Container;

class DeviceReconciliationService
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $memoryCommands = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $memorySnapshots = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $memoryWorkItems = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $memoryRuns = [];

    private int $nextRunId = 1;

    private int $nextItemId = 1;

    public function __construct(
        private readonly DeviceOpsService $deviceOpsService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function run(array $payload = []): array
    {
        if ($this->useMemoryStore()) {
            $run = [
                'id' => $this->nextRunId++,
                'run_no' => 'dev-rec-test-' . $this->nextRunId,
                'scope_type' => $payload['scope_type'] ?? 'platform',
                'scope_id' => $payload['scope_id'] ?? null,
                'status' => 'finished',
                'summary' => 'Skeleton reconciliation run completed.',
                'started_at' => (new DateTimeImmutable('-1 minute'))->format(DATE_ATOM),
                'finished_at' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
                'payload_json' => $payload,
            ];

            $items = $this->buildReconciliationItemsFromMemory($run);
            $this->memoryRuns[] = $run + ['items' => $items];

            return [
                'run' => $run,
                'items' => $items,
            ];
        }

        $run = DeviceReconciliationRun::query()->create([
            'run_no' => 'dev-rec-' . now()->format('YmdHis'),
            'scope_type' => $payload['scope_type'] ?? 'platform',
            'scope_id' => $payload['scope_id'] ?? null,
            'status' => 'finished',
            'summary' => 'Skeleton reconciliation run completed.',
            'started_at' => new DateTimeImmutable('-1 minute'),
            'finished_at' => new DateTimeImmutable('now'),
            'payload_json' => $payload,
        ]);

        $items = [];

        $missingExecution = DeviceCommand::query()
            ->whereIn('status', ['SENT', 'ACK_FAILED'])
            ->limit(20)
            ->get();

        foreach ($missingExecution as $command) {
            $items[] = DeviceReconciliationItem::query()->create([
                'run_id' => $run->getAttribute('id'),
                'device_id' => $command->getAttribute('device_id'),
                'command_no' => $command->getAttribute('command_no'),
                'anomaly_code' => 'command_sent_but_not_executed',
                'severity' => 'warning',
                'status' => 'open',
                'summary' => 'Command sent but execution receipt/state confirmation is incomplete.',
                'payload_json' => $command->toArray(),
            ])->toArray();
        }

        $unsyncedState = DeviceStateSnapshot::query()->limit(50)->get();

        foreach ($unsyncedState as $snapshot) {
            $snapshotJson = $snapshot->getAttribute('snapshot_json') ?? [];
            if (($snapshotJson['last_receipt_no'] ?? null) === null || (string) ($snapshotJson['state_confidence'] ?? '') !== 'low') {
                continue;
            }

            $items[] = DeviceReconciliationItem::query()->create([
                'run_id' => $run->getAttribute('id'),
                'device_id' => $snapshot->getAttribute('device_id'),
                'command_no' => $snapshotJson['last_command_no'] ?? null,
                'anomaly_code' => 'device_executed_but_state_not_synced',
                'severity' => 'warning',
                'status' => 'open',
                'summary' => 'Receipt exists but read model confidence remains low.',
                'payload_json' => $snapshotJson,
            ])->toArray();
        }

        $staleRecovered = DeviceAlertWorkItem::query()
            ->where('status', DeviceAlertWorkbenchService::STATUS_PROCESSING)
            ->whereNotNull('resolved_at')
            ->limit(20)
            ->get();

        foreach ($staleRecovered as $workItem) {
            $items[] = DeviceReconciliationItem::query()->create([
                'run_id' => $run->getAttribute('id'),
                'device_id' => $workItem->getAttribute('device_id'),
                'command_no' => null,
                'alert_work_item_id' => $workItem->getAttribute('id'),
                'anomaly_code' => 'alert_recovered_but_workbench_open',
                'severity' => 'info',
                'status' => 'open',
                'summary' => 'Alert already recovered, but workbench item is still open.',
                'payload_json' => $workItem->toArray(),
            ])->toArray();
        }

        $this->deviceOpsService->logOperation([
            'action_code' => 'device.reconciliation.run',
            'status' => 'finished',
            'note' => 'Device reconciliation skeleton executed.',
            'payload' => [
                'run_id' => $run->getAttribute('id'),
                'items' => count($items),
            ],
        ]);

        return [
            'run' => $run->toArray(),
            'items' => $items,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRuns(): array
    {
        if ($this->useMemoryStore()) {
            return $this->memoryRuns;
        }

        return DeviceReconciliationRun::query()
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (DeviceReconciliationRun $run): array => $run->toArray())
            ->all();
    }

    /**
     * @param list<array<string, mixed>> $commands
     * @param list<array<string, mixed>> $snapshots
     * @param list<array<string, mixed>> $workItems
     */
    public function seedTestingData(array $commands = [], array $snapshots = [], array $workItems = []): void
    {
        $this->memoryCommands = $commands;
        $this->memorySnapshots = $snapshots;
        $this->memoryWorkItems = $workItems;
    }

    /**
     * @param array<string, mixed> $run
     * @return list<array<string, mixed>>
     */
    private function buildReconciliationItemsFromMemory(array $run): array
    {
        $items = [];

        foreach ($this->memoryCommands as $command) {
            if (! in_array((string) ($command['status'] ?? ''), ['SENT', 'ACK_FAILED'], true)) {
                continue;
            }

            $items[] = [
                'id' => $this->nextItemId++,
                'run_id' => $run['id'],
                'device_id' => $command['device_id'] ?? null,
                'command_no' => $command['command_no'] ?? null,
                'alert_work_item_id' => null,
                'anomaly_code' => 'command_sent_but_not_executed',
                'severity' => 'warning',
                'status' => 'open',
                'summary' => 'Command sent but execution receipt/state confirmation is incomplete.',
                'payload_json' => $command,
            ];
        }

        foreach ($this->memorySnapshots as $snapshot) {
            if (($snapshot['last_receipt_no'] ?? null) === null || (string) ($snapshot['state_confidence'] ?? '') !== 'low') {
                continue;
            }

            $items[] = [
                'id' => $this->nextItemId++,
                'run_id' => $run['id'],
                'device_id' => $snapshot['device_id'] ?? null,
                'command_no' => $snapshot['last_command_no'] ?? null,
                'alert_work_item_id' => null,
                'anomaly_code' => 'device_executed_but_state_not_synced',
                'severity' => 'warning',
                'status' => 'open',
                'summary' => 'Receipt exists but read model confidence remains low.',
                'payload_json' => $snapshot,
            ];
        }

        foreach ($this->memoryWorkItems as $workItem) {
            if ((string) ($workItem['status'] ?? '') !== DeviceAlertWorkbenchService::STATUS_PROCESSING || ($workItem['resolved_at'] ?? null) === null) {
                continue;
            }

            $items[] = [
                'id' => $this->nextItemId++,
                'run_id' => $run['id'],
                'device_id' => $workItem['device_id'] ?? null,
                'command_no' => null,
                'alert_work_item_id' => $workItem['id'] ?? null,
                'anomaly_code' => 'alert_recovered_but_workbench_open',
                'severity' => 'info',
                'status' => 'open',
                'summary' => 'Alert already recovered, but workbench item is still open.',
                'payload_json' => $workItem,
            ];
        }

        return $items;
    }

    private function useMemoryStore(): bool
    {
        $container = Container::getInstance();

        return $container === null || ! $container->bound('db');
    }
}
