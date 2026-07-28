<?php

declare(strict_types=1);

namespace App\Shared\Support\Lock;

use DateTimeInterface;

final class LockKey
{
    private function __construct()
    {
    }

    public static function bookingSlot(
        int $roomId,
        DateTimeInterface|int $startAt,
        DateTimeInterface|int $endAt,
    ): string {
        return self::scoped(
            'booking',
            'room',
            (string) $roomId,
            'slot',
            (string) self::toTimestamp($startAt),
            (string) self::toTimestamp($endAt),
        );
    }

    public static function bookingRoom(int $roomId): string
    {
        return self::scoped(
            'booking',
            'room',
            (string) $roomId,
            'timeline',
        );
    }

    public static function paymentCallback(
        string $channel,
        string $outTradeNo,
    ): string {
        return self::scoped(
            'payment',
            'callback',
            $channel,
            $outTradeNo,
        );
    }

    public static function paymentCallbackRefund(
        string $channel,
        string $outRefundNo,
    ): string {
        return self::scoped(
            'payment',
            'callback',
            'refund',
            $channel,
            $outRefundNo,
        );
    }

    public static function paymentCallbackChannelTrade(
        string $channel,
        string $channelTradeNo,
    ): string {
        return self::scoped(
            'payment',
            'callback',
            'channel_trade',
            $channel,
            $channelTradeNo,
        );
    }

    public static function scoped(string $scope, string ...$segments): string
    {
        $parts = array_merge([$scope], $segments);

        return implode(':', array_map(
            static fn (string $segment): string => trim($segment),
            $parts
        ));
    }

    private static function toTimestamp(DateTimeInterface|int $value): int
    {
        return $value instanceof DateTimeInterface
            ? $value->getTimestamp()
            : $value;
    }
}
