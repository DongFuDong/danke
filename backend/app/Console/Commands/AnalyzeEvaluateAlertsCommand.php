<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\DataAnalysis\Application\Services\BusinessAlertEvaluationService;
use App\Modules\DataAnalysis\Application\Services\StoreHealthScoringService;
use Illuminate\Console\Command;

class AnalyzeEvaluateAlertsCommand extends Command
{
    protected $signature = 'analysis:evaluate-alerts
        {--date= : Evaluate one stat date (YYYY-MM-DD)}
        {--store-id= : Restrict to one store}
        {--json : Output structured JSON}';

    protected $description = 'Evaluate store health scores and business alerts for analytics.';

    public function handle(
        StoreHealthScoringService $storeHealthScoringService,
        BusinessAlertEvaluationService $businessAlertEvaluationService,
    ): int {
        $options = [
            'date' => $this->option('date'),
            'store_id' => $this->option('store-id'),
        ];

        $scoreResult = $storeHealthScoringService->score($options);
        $alertResult = $businessAlertEvaluationService->evaluate($options);

        $result = [
            'stat_date' => $scoreResult['stat_date'],
            'store_health_scores' => $scoreResult,
            'business_alerts' => $alertResult,
        ];

        if ((bool) $this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Evaluated %d store health score(s), triggered %d alert(s), recovered %d alert(s).',
            (int) $scoreResult['store_count'],
            (int) $alertResult['triggered_count'],
            (int) $alertResult['recovered_count']
        ));

        foreach ($alertResult['items'] as $item) {
            $this->line(sprintf(
                '[%s] %s (%s)',
                (string) $item['severity'],
                (string) $item['title'],
                (string) $item['status']
            ));
        }

        return self::SUCCESS;
    }
}
