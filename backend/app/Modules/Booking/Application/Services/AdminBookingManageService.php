<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminBookingManageService
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function cancelReservation(string $reservationNo, array $payload = []): array
    {
        if (! Schema::hasTable('reservations')) {
            abort(500, 'reservations table not found.');
        }

        $reservation = DB::table('reservations')
            ->where('reservation_no', $reservationNo)
            ->first();

        if ($reservation === null) {
            abort(404, '预约不存在。');
        }

        DB::transaction(function () use ($reservationNo, $payload): void {
            DB::table('reservations')
                ->where('reservation_no', $reservationNo)
                ->update([
                    'status' => 'cancelled',
                    'meta' => $this->mergeMeta('reservations', 'reservation_no', $reservationNo, [
                        'cancel_reason' => $payload['reason'] ?? 'admin_cancel',
                        'cancel_operator' => $payload['operator'] ?? 'admin',
                        'cancelled_at' => now()->toDateTimeString(),
                    ]),
                    'updated_at' => now(),
                ]);

            if (Schema::hasTable('reservation_slots')) {
                DB::table('reservation_slots')
                    ->where('reservation_no', $reservationNo)
                    ->update([
                        'status' => 'cancelled',
                        'updated_at' => now(),
                    ]);
            }

            if (Schema::hasTable('booking_locks')) {
                DB::table('booking_locks')
                    ->where('reservation_no', $reservationNo)
                    ->whereIn('status', ['held', 'promoted'])
                    ->update([
                        'status' => 'released',
                        'released_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        });

        return [
            'action' => 'cancel_reservation',
            'status' => 'cancelled',
            'reservation_no' => $reservationNo,
            'released_occupancy' => Schema::hasTable('booking_locks'),
            'message' => '预约已取消，相关预约时段和占用锁已同步释放。',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function refundStatus(string $reservationNo): array
    {
        if (! Schema::hasTable('reservations')) {
            abort(500, 'reservations table not found.');
        }

        $reservation = DB::table('reservations')
            ->where('reservation_no', $reservationNo)
            ->first();

        if ($reservation === null) {
            abort(404, '预约不存在。');
        }

        $payment = $this->decodeJson($reservation->payment_snapshot);
        $meta = $this->decodeJson($reservation->meta);
        $refund = is_array($meta) ? ($meta['refund'] ?? null) : null;

        return [
            'action' => 'refund_status',
            'reservation_no' => $reservationNo,
            'reservation_status' => (string) $reservation->status,
            'refund_status' => is_array($refund)
                ? (string) ($refund['status'] ?? 'unknown')
                : ($reservation->status === 'cancelled' ? 'not_started' : 'none'),
            'payment_snapshot' => $payment,
            'refund_snapshot' => $refund,
            'can_request_refund' => $reservation->paid_at !== null && in_array((string) $reservation->status, ['cancelled', 'refund_pending'], true),
            'message' => '退款状态来自 reservations.payment_snapshot/meta，后续可接入退款中心交易号。',
        ];
    }

    /**
     * @param array<string, mixed> $patch
     */
    private function mergeMeta(string $table, string $key, string $value, array $patch): ?string
    {
        $row = DB::table($table)->where($key, $value)->first();
        $current = $row ? $this->decodeJson($row->meta ?? null) : [];
        $current = is_array($current) ? $current : [];

        return json_encode($current + $patch, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }
}
