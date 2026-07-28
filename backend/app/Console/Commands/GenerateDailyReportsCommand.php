<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\DataAnalysis\Application\Services\DailyReportGenerationService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class GenerateDailyReportsCommand extends Command
{
    protected $signature = 'reports:generate-daily
        {--date= : Generate reports for one stat date (YYYY-MM-DD)}
        {--from= : Backfill start date (YYYY-MM-DD)}
        {--to= : Backfill end date (YYYY-MM-DD)}
        {--store-id= : Restrict to one store scope}
        {--franchisee-id= : Restrict to one franchisee scope}
        {--json : Output structured JSON}';

    protected $description = 'Generate daily report summaries and ranking detail rows for analytics.';

    public function handle(DailyReportGenerationService $service): int
    {
        $options = [
            'date' => $this->option('date'),
            'from' => $this->option('from'),
            'to' => $this->option('to'),
            'store_id' => $this->option('store-id'),
            'franchisee_id' => $this->option('franchisee-id'),
        ];

        if ($options['date'] && ($options['from'] || $options['to'])) {
            throw new InvalidArgumentException('Use either --date or --from/--to, not both.');
        }

        $result = $service->generate($options);

        if ((bool) $this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Generated %d daily report batch(es), %d summaries, %d detail rows.',
            (int) $result['date_count'],
            (int) $result['reports_written'],
            (int) $result['detail_rows_written']
        ));

        foreach ($result['items'] as $item) {
            $this->line(sprintf(
                '%s => reports=%d, details=%d',
                (string) $item['stat_date'],
                (int) $item['report_count'],
                (int) $item['detail_row_count']
            ));
        }

        return self::SUCCESS;
    }
}
