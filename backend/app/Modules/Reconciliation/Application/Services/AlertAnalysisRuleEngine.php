<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

class AlertAnalysisRuleEngine
{
    /**
     * @param list<array<string, mixed>> $rules
     * @param list<array<string, mixed>> $facts
     * @return list<array<string, mixed>>
     */
    public function evaluate(array $rules, array $facts): array
    {
        $events = [];

        foreach ($rules as $rule) {
            $metricCode = (string) ($rule['metric_code'] ?? '');
            $threshold = (float) ($rule['threshold'] ?? 0);

            foreach ($facts as $fact) {
                if (($fact['metric_code'] ?? null) !== $metricCode) {
                    continue;
                }

                if ((float) ($fact['metric_value'] ?? 0) > $threshold) {
                    $events[] = [
                        'rule_code' => $rule['rule_code'] ?? 'RULE-UNKNOWN',
                        'metric_code' => $metricCode,
                        'metric_value' => (string) ($fact['metric_value'] ?? '0'),
                        'status' => 'triggered',
                    ];
                }
            }
        }

        return $events;
    }
}
