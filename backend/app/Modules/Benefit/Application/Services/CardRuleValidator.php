<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Services;

use DateTimeImmutable;

class CardRuleValidator
{
    /**
     * @param array<string, mixed> $template
     * @param array<string, mixed> $ruleSnapshot
     * @return array{
     *   status:string,
     *   issues:list<array{code:string,level:string,message:string}>,
     *   checked_at:string,
     *   notes:list<string>
     * }
     */
    public function validateTemplate(array $template, array $ruleSnapshot): array
    {
        $issues = [];
        $notes = [
            '卡券时段规则区分领取时间限制与可预约时间限制，两者不能混用。',
            '适用预约时段限制的是用户实际预约的开始/结束时段，不是下单时间。',
        ];

        $status = (string) ($template['status'] ?? 'draft');
        $benefitType = (string) ($template['benefit_type'] ?? '');

        $this->appendDateRangeIssues(
            $issues,
            prefix: 'global_validity',
            startAt: $template['valid_from'] ?? null,
            endAt: $template['valid_until'] ?? null,
            label: '模板有效期',
        );

        $claimWindow = $this->arrayValue($ruleSnapshot['claim_window'] ?? null);
        $reservationWindow = $this->arrayValue($ruleSnapshot['reservation_window'] ?? null);

        $this->appendWindowIssues($issues, $claimWindow, 'claim_window', '领取时间限制');
        $this->appendWindowIssues($issues, $reservationWindow, 'reservation_window', '可预约时间限制');

        if (in_array($benefitType, ['coupon', 'third_party_coupon'], true)) {
            if ($reservationWindow === []) {
                $issues[] = [
                    'code' => 'reservation_window_missing',
                    'level' => $status === 'active' ? 'error' : 'warning',
                    'message' => '卡券与第三方券必须明确配置可预约时间限制，且该限制针对预约时段而不是下单时间。',
                ];
            }

            $applicableStoreIds = $this->intList($ruleSnapshot['applicable_store_ids'] ?? []);
            if ($applicableStoreIds === []) {
                $issues[] = [
                    'code' => 'store_scope_missing',
                    'level' => $status === 'active' ? 'warning' : 'info',
                    'message' => '建议为卡券配置适用门店范围，避免规则上线后默认全门店放开。',
                ];
            }
        }

        if ($benefitType === 'third_party_coupon') {
            $mapping = $this->arrayValue($ruleSnapshot['third_party_mapping'] ?? null);
            $channelType = trim((string) ($mapping['channel_type'] ?? ''));

            if ($channelType === '') {
                $issues[] = [
                    'code' => 'third_party_channel_missing',
                    'level' => 'error',
                    'message' => '第三方券模板必须配置渠道类型，例如美团或抖音。',
                ];
            }

            if (trim((string) ($mapping['external_product_id'] ?? '')) === '') {
                $issues[] = [
                    'code' => 'third_party_product_missing',
                    'level' => $status === 'active' ? 'warning' : 'info',
                    'message' => '建议补齐第三方商品映射，便于核销和异常排查。',
                ];
            }
        }

        $claimWindowMode = (string) ($claimWindow['mode'] ?? '');
        $reservationWindowMode = (string) ($reservationWindow['mode'] ?? '');
        if ($claimWindowMode !== '' && $claimWindowMode === $reservationWindowMode && $claimWindow !== [] && $reservationWindow !== []) {
            $notes[] = '领取时间限制与可预约时间限制当前使用同一模式，请确认这是业务有意为之。';
        }

        return [
            'status' => collect($issues)->contains(fn (array $issue): bool => $issue['level'] === 'error') ? 'failed' : 'pass',
            'issues' => $issues,
            'checked_at' => now()->toDateTimeString(),
            'notes' => $notes,
        ];
    }

    /**
     * @param list<array{code:string,level:string,message:string}> $issues
     */
    private function appendWindowIssues(array &$issues, array $window, string $prefix, string $label): void
    {
        if ($window === []) {
            return;
        }

        $this->appendDateRangeIssues(
            $issues,
            prefix: $prefix,
            startAt: $window['start_at'] ?? null,
            endAt: $window['end_at'] ?? null,
            label: $label,
        );

        $dailyRanges = is_array($window['daily_ranges'] ?? null) ? $window['daily_ranges'] : [];
        foreach ($dailyRanges as $index => $range) {
            if (!is_array($range)) {
                $issues[] = [
                    'code' => "{$prefix}_daily_range_invalid",
                    'level' => 'error',
                    'message' => "{$label}的第 ".($index + 1).' 个日时段不是合法对象。',
                ];
                continue;
            }

            $start = trim((string) ($range['start'] ?? ''));
            $end = trim((string) ($range['end'] ?? ''));

            if ($start === '' || $end === '') {
                $issues[] = [
                    'code' => "{$prefix}_daily_range_missing",
                    'level' => 'error',
                    'message' => "{$label}的第 ".($index + 1).' 个日时段缺少开始或结束时间。',
                ];
                continue;
            }

            if ($start >= $end) {
                $issues[] = [
                    'code' => "{$prefix}_daily_range_order",
                    'level' => 'error',
                    'message' => "{$label}的第 ".($index + 1).' 个日时段开始时间必须早于结束时间。',
                ];
            }
        }
    }

    /**
     * @param list<array{code:string,level:string,message:string}> $issues
     */
    private function appendDateRangeIssues(array &$issues, string $prefix, mixed $startAt, mixed $endAt, string $label): void
    {
        if ($startAt === null || $endAt === null || $startAt === '' || $endAt === '') {
            return;
        }

        try {
            $start = new DateTimeImmutable((string) $startAt);
            $end = new DateTimeImmutable((string) $endAt);
        } catch (\Throwable) {
            $issues[] = [
                'code' => "{$prefix}_date_invalid",
                'level' => 'error',
                'message' => "{$label}存在无法解析的时间格式。",
            ];
            return;
        }

        if ($start > $end) {
            $issues[] = [
                'code' => "{$prefix}_date_order",
                'level' => 'error',
                'message' => "{$label}开始时间必须早于结束时间。",
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function arrayValue(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<int>
     */
    private function intList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_map(
            static fn (mixed $item): int => (int) $item,
            array_filter($value, static fn (mixed $item): bool => is_numeric($item))
        ));
    }
}
