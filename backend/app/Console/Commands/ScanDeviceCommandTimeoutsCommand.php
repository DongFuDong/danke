<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Device\Application\Tasks\DeviceCommandTimeoutScanTask;
use DateTimeImmutable;
use Illuminate\Console\Command;

class ScanDeviceCommandTimeoutsCommand extends Command
{
    protected $signature = 'device:commands:scan-timeouts {--now=} {--json}';

    protected $description = 'Scan device commands and mark timed out commands for retry handling.';

    public function handle(DeviceCommandTimeoutScanTask $task): int
    {
        $nowOption = $this->option('now');
        $now = is_string($nowOption) && $nowOption !== ''
            ? new DateTimeImmutable($nowOption)
            : new DateTimeImmutable('now');

        $timedOut = $task->run($now);
        $payload = [
            'timed_out_count' => count($timedOut),
            'command_nos' => $timedOut,
            'scanned_at' => $now->format(DATE_ATOM),
        ];

        if ((bool) $this->option('json')) {
            $this->line(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $this->info(sprintf('Timed out %d device commands.', $payload['timed_out_count']));
        foreach ($timedOut as $commandNo) {
            $this->line($commandNo);
        }

        return self::SUCCESS;
    }
}
