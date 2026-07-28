<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Mappers;

use App\Modules\Booking\Domain\Enums\BookingStatus;
use DateTimeImmutable;

class LegacyPrebookMapper
{
    /**
     * hy_prebook.status / hy_prebook_sub.status mapping:
     * - 0 => CANCELLED
     * - 1 => PENDING_PAYMENT
     * - 2 => WAIT_USE
     * - 3 => IN_USE
     * - 4 => COMPLETED
     */
    public function statusMapping(): array
    {
        return [
            0 => BookingStatus::CANCELLED,
            1 => BookingStatus::PENDING_PAYMENT,
            2 => BookingStatus::WAIT_USE,
            3 => BookingStatus::IN_USE,
            4 => BookingStatus::COMPLETED,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function legacyFieldMap(): array
    {
        return [
            'hy_prebook.id' => 'reservations.legacy_source_id / reservations.legacy_reservation_id',
            'hy_prebook.out_trade_no' => 'reservations.reservation_no',
            'hy_prebook.member_id' => 'reservations.member_id',
            'hy_prebook.store_id' => 'reservations.store_id',
            'hy_prebook.carport_id' => 'reservations.room_id',
            'hy_prebook.origin_carport_id' => 'reservations.origin_room_id',
            'hy_prebook.status' => 'reservations.status',
            'hy_prebook.start_time' => 'reservations.start_at',
            'hy_prebook.end_time' => 'reservations.end_at',
            'hy_prebook.orig_end_time' => 'reservations.original_end_at',
            'hy_prebook.pay_time' => 'reservations.paid_at',
            'hy_prebook.transfer_time' => 'reservations.converted_at',
            'hy_prebook.price_content' => 'reservations.price_snapshot',
            'hy_prebook.in_wash_price' => 'reservations.active_price_rule_snapshot',
            'hy_prebook_sub.prebook_id' => 'reservation_segments.reservation_id / reservation_segments.legacy_parent_id',
            'hy_prebook_sub.store_price_id' => 'reservation_segments.package_plan_id',
            'hy_prebook_sub.plan_time' => 'reservation_segments.duration_seconds',
            'hy_prebook_sub.plan_price' => 'reservation_segments.amount_snapshot',
        ];
    }

    /**
     * @param array<string, mixed> $legacyPrebook
     * @return array<string, mixed>
     */
    public function mapPrebook(array $legacyPrebook): array
    {
        return [
            'legacy_source_table' => 'hy_prebook',
            'legacy_source_id' => $legacyPrebook['id'] ?? null,
            'legacy_reservation_id' => $legacyPrebook['id'] ?? null,
            'reservation_no' => $legacyPrebook['out_trade_no'] ?? null,
            'member_id' => $legacyPrebook['member_id'] ?? null,
            'store_id' => $legacyPrebook['store_id'] ?? null,
            'room_id' => $legacyPrebook['carport_id'] ?? null,
            'origin_room_id' => $legacyPrebook['origin_carport_id'] ?? $legacyPrebook['carport_id'] ?? null,
            'status' => $this->mapLegacyStatus((int) ($legacyPrebook['status'] ?? 0))->value,
            'order_type' => $legacyPrebook['order_type'] ?? null,
            'pay_type' => $legacyPrebook['pay_type'] ?? null,
            'start_at' => $this->toDateTimeString($legacyPrebook['start_time'] ?? null),
            'end_at' => $this->toDateTimeString($legacyPrebook['end_time'] ?? null),
            'original_end_at' => $this->toDateTimeString($legacyPrebook['orig_end_time'] ?? null),
            'paid_at' => $this->toDateTimeString($legacyPrebook['pay_time'] ?? null),
            'converted_at' => $this->toDateTimeString($legacyPrebook['transfer_time'] ?? null),
            'price_snapshot' => $legacyPrebook['price_content'] ?? null,
            'active_price_rule_snapshot' => $legacyPrebook['in_wash_price'] ?? null,
            'payment_snapshot' => [
                'balance_amount' => $legacyPrebook['balance_amount'] ?? null,
                'online_amount' => $legacyPrebook['online_amount'] ?? null,
                'card_price' => $legacyPrebook['card_price'] ?? null,
                'card_free_time' => $legacyPrebook['card_free_time'] ?? null,
                'card_free_price' => $legacyPrebook['card_free_price'] ?? null,
            ],
            'meta' => [
                'legacy_order_id' => $legacyPrebook['order_id'] ?? null,
                'is_now_start' => (bool) ($legacyPrebook['is_now_start'] ?? false),
                'is_reschedule' => (bool) ($legacyPrebook['is_reschedule'] ?? false),
                'has_renew' => (bool) ($legacyPrebook['has_renew'] ?? false),
                'total_game_time' => $legacyPrebook['total_game_time'] ?? null,
                'member_card_id' => $legacyPrebook['member_card_id'] ?? null,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyPrebookSub
     * @return array<string, mixed>
     */
    public function mapPrebookSub(array $legacyPrebookSub): array
    {
        return [
            'legacy_source_table' => 'hy_prebook_sub',
            'legacy_source_id' => $legacyPrebookSub['id'] ?? null,
            'legacy_parent_id' => $legacyPrebookSub['prebook_id'] ?? null,
            'reservation_no' => $legacyPrebookSub['out_trade_no'] ?? null,
            'reservation_id' => $legacyPrebookSub['prebook_id'] ?? null,
            'room_id' => $legacyPrebookSub['carport_id'] ?? null,
            'package_plan_id' => $legacyPrebookSub['store_price_id'] ?? null,
            'status' => $this->mapLegacyStatus((int) ($legacyPrebookSub['status'] ?? 0))->value,
            'start_at' => $this->toDateTimeString($legacyPrebookSub['start_time'] ?? null),
            'end_at' => $this->toDateTimeString($legacyPrebookSub['end_time'] ?? null),
            'duration_seconds' => isset($legacyPrebookSub['plan_time'])
                ? ((int) $legacyPrebookSub['plan_time']) * 60
                : null,
            'amount_snapshot' => [
                'plan_price' => $legacyPrebookSub['plan_price'] ?? null,
                'card_price' => $legacyPrebookSub['card_price'] ?? null,
                'balance_amount' => $legacyPrebookSub['balance_amount'] ?? null,
                'online_amount' => $legacyPrebookSub['online_amount'] ?? null,
            ],
            'meta' => [
                'price_content' => $legacyPrebookSub['price_content'] ?? null,
                'in_wash_price' => $legacyPrebookSub['in_wash_price'] ?? null,
                'member_card_id' => $legacyPrebookSub['member_card_id'] ?? null,
            ],
        ];
    }

    private function mapLegacyStatus(int $legacyStatus): BookingStatus
    {
        return $this->statusMapping()[$legacyStatus] ?? BookingStatus::EXCEPTION;
    }

    private function toDateTimeString(int|string|null $timestamp): ?string
    {
        if ($timestamp === null || $timestamp === '' || (int) $timestamp <= 0) {
            return null;
        }

        return (new DateTimeImmutable('@' . (int) $timestamp))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->format(DATE_ATOM);
    }
}
