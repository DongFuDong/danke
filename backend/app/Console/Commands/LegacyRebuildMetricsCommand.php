<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\LegacyMigration\Application\Services\LegacyMigrationService;
use Illuminate\Console\Command;

class LegacyRebuildMetricsCommand extends Command
{
    protected $signature = 'legacy:rebuild-metrics
        {--date= : One stat date YYYY-MM-DD}
        {--from= : Backfill start date YYYY-MM-DD}
        {--to= : Backfill end date YYYY-MM-DD}
        {--store-id= : Restrict one store}
        {--franchisee-id= : Restrict one franchisee}
        {--json : Output JSON}';

    protected $description = 'Rebuild analytics metrics after raw legacy transaction migration instead of copying old report tables.';

    public function handle(LegacyMigrationService $service): int
    {
        $result = $service->rebuildMetrics([
            'date' => $this->option('date'),
            'from' => $this->option('from'),
            'to' => $this->option('to'),
            'store_id' => $this->option('store-id'),
            'franchisee_id' => $this->option('franchisee-id'),
        ]);

        if ((bool) $this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->info('Legacy metrics rebuild finished.');
        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
