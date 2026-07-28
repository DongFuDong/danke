<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Device\Application\Tasks\DeviceCommandRetryTask;
use Illuminate\Console\Command;

class RetryDeviceCommandsCommand extends Command
{
    protected $signature = 'device:commands:retry {--json}';

    protected $description = 'Move failed or timed out device commands into retry flow and queue them again.';

    public function handle(DeviceCommandRetryTask $task): int
    {
        $retried = $task->run();
        $payload = [
            'retried_count' => count($retried),
            'command_nos' => $retried,
        ];

        if ((bool) $this->option('json')) {
            $this->line(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $this->info(sprintf('Queued %d device commands for retry.', $payload['retried_count']));
        foreach ($retried as $commandNo) {
            $this->line($commandNo);
        }

        return self::SUCCESS;
    }
}
