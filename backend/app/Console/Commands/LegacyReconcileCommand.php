<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\LegacyMigration\Application\Services\LegacyMigrationService;
use Illuminate\Console\Command;

class LegacyReconcileCommand extends Command
{
    protected $signature = 'legacy:reconcile
        {domain : Domain code from legacy migration registry}
        {--batch-no= : Existing migration batch number}
        {--json : Output JSON}';

    protected $description = 'Reconcile one migrated legacy domain by legacy_count vs mapped_count vs issue_count.';

    public function handle(LegacyMigrationService $service): int
    {
        $result = $service->reconcileDomain((string) $this->argument('domain'), [
            'batch_no' => $this->option('batch-no'),
        ]);

        if ((bool) $this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Legacy reconcile complete. batch=%s domain=%s',
            (string) $result['batch_no'],
            (string) $result['domain'],
        ));

        foreach ($result['items'] as $item) {
            $this->line(sprintf(
                '%s -> %s legacy=%d mapped=%d skipped=%d issues=%d',
                (string) $item['legacy_table'],
                (string) $item['target_table'],
                (int) $item['legacy_count'],
                (int) $item['mapped_count'],
                (int) $item['skipped_count'],
                (int) $item['issue_count'],
            ));
        }

        return self::SUCCESS;
    }
}
