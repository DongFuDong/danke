<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Application\Services;

class StoreBusinessHourService
{
    /**
     * @return list<string>
     */
    public function supportedBusinessTypes(): array
    {
        return ['general', 'table_tennis', 'chess_card'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function placeholderTemplate(int $storeId): array
    {
        return $this->defaultTemplate($storeId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defaultTemplate(int $storeId): array
    {
        return [
            [
                'store_id' => $storeId,
                'business_type' => 'general',
                'weekday' => null,
                'enabled' => true,
                'start_time' => '09:00:00',
                'end_time' => '23:00:00',
                'cross_day' => false,
            ],
            [
                'store_id' => $storeId,
                'business_type' => 'table_tennis',
                'weekday' => null,
                'enabled' => true,
                'start_time' => '09:00:00',
                'end_time' => '23:00:00',
                'cross_day' => false,
            ],
            [
                'store_id' => $storeId,
                'business_type' => 'chess_card',
                'weekday' => null,
                'enabled' => true,
                'start_time' => '10:00:00',
                'end_time' => '02:00:00',
                'cross_day' => true,
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $hours
     * @return list<array<string, mixed>>
     */
    public function sortHours(array $hours): array
    {
        usort($hours, function (array $left, array $right): int {
            $businessTypeCompare = strcmp((string) $left['business_type'], (string) $right['business_type']);
            if ($businessTypeCompare !== 0) {
                return $businessTypeCompare;
            }

            $leftWeekday = $left['weekday'] ?? -1;
            $rightWeekday = $right['weekday'] ?? -1;

            return (int) $leftWeekday <=> (int) $rightWeekday;
        });

        return $hours;
    }
}
