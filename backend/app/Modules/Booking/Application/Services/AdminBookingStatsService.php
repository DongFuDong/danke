<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

class AdminBookingStatsService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        return [
            'module' => 'Booking',
            'surface' => 'admin',
            'action' => 'reservation_stats',
            'status' => 'placeholder',
            'filters' => $filters,
            'required_permissions' => ['reservation.view'],
            'reusable_by' => [
                'reservation_admin',
                'data_center',
                'insights',
            ],
            'metrics' => [
                $this->metric('reservation_volume', 'Reservation volume', 'timeseries'),
                $this->metric('cancel_rate', 'Cancel rate', 'ratio'),
                $this->metric('hot_time_slots', 'Hot time slots', 'ranking'),
                $this->metric('room_utilization', 'Room utilization', 'ratio'),
                $this->metric('transfer_fail_count', 'Transfer fail count', 'counter'),
            ],
            'message' => 'Admin reservation stats skeleton is ready.',
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function metric(string $key, string $label, string $shape): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'shape' => $shape,
            'status' => 'placeholder',
            'value' => null,
        ];
    }
}
