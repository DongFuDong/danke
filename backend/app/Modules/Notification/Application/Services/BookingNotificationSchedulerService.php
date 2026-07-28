<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Services;

use App\Modules\Booking\Domain\Events\BookingNearStart;
use App\Modules\Booking\Domain\Events\BookingStartDue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

final class BookingNotificationSchedulerService
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function dispatch(array $payload = []): array
    {
        if (! Schema::hasTable('reservations')) {
            return [
                'status' => 'skipped',
                'reason' => 'reservations_table_missing',
            ];
        }

        $now = isset($payload['now']) && is_string($payload['now']) && trim($payload['now']) !== ''
            ? CarbonImmutable::parse((string) $payload['now'])
            : CarbonImmutable::now();

        $startOfDay = $now->startOfDay();
        $endOfDay = $now->endOfDay();
        $nearStartFrom = $now->addMinutes(29);
        $nearStartTo = $now->addMinutes(31);

        $baseQuery = DB::table('reservations')
            ->whereNotNull('start_at')
            ->whereRaw('LOWER(COALESCE(status, "")) NOT IN ("cancelled", "completed", "expired")');

        $startDayRows = (clone $baseQuery)
            ->whereBetween('start_at', [$startOfDay->toDateTimeString(), $endOfDay->toDateTimeString()])
            ->orderBy('start_at')
            ->get(['reservation_no', 'start_at', 'store_id', 'room_id']);

        $nearStartRows = (clone $baseQuery)
            ->whereBetween('start_at', [$nearStartFrom->toDateTimeString(), $nearStartTo->toDateTimeString()])
            ->orderBy('start_at')
            ->get(['reservation_no', 'start_at', 'store_id', 'room_id']);

        foreach ($startDayRows as $row) {
            Event::dispatch(new BookingStartDue(
                reservationNo: (string) $row->reservation_no,
                context: [
                    'triggered_by' => 'booking:dispatch-notifications',
                    'mode' => 'start_day',
                    'start_at' => (string) $row->start_at,
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                ],
            ));
        }

        foreach ($nearStartRows as $row) {
            Event::dispatch(new BookingNearStart(
                reservationNo: (string) $row->reservation_no,
                context: [
                    'triggered_by' => 'booking:dispatch-notifications',
                    'mode' => 'near_start',
                    'start_at' => (string) $row->start_at,
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                ],
            ));
        }

        return [
            'status' => 'ok',
            'now' => $now->toDateTimeString(),
            'start_day_count' => $startDayRows->count(),
            'near_start_count' => $nearStartRows->count(),
            'start_day_reservation_nos' => $startDayRows->pluck('reservation_no')->values()->all(),
            'near_start_reservation_nos' => $nearStartRows->pluck('reservation_no')->values()->all(),
        ];
    }
}
