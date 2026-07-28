<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\ParsedPaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackLockKeyDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCallbackType;
use App\Shared\Support\Lock\LockKey;
use App\Shared\Support\Lock\LockService;
use App\Shared\Support\Lock\Exceptions\LockUnavailableException;

class PaymentCallbackLockService
{
    public function __construct(
        private readonly LockService $lockService,
    ) {
    }

    public function buildLockKeys(ParsedPaymentCallbackDto $callback): PaymentCallbackLockKeyDto
    {
        $keys = [];

        if ($callback->callbackType === PaymentCallbackType::REFUND) {
            $keys[] = LockKey::paymentCallbackRefund(
                $callback->channel->value,
                $callback->outRefundNo ?? $callback->outTradeNo,
            );
        } else {
            $keys[] = LockKey::paymentCallback(
                $callback->channel->value,
                $callback->outTradeNo,
            );
        }

        if ($callback->channelTradeNo !== null) {
            $keys[] = LockKey::paymentCallbackChannelTrade(
                $callback->channel->value,
                $callback->channelTradeNo,
            );
        }

        if ($callback->channelRefundNo !== null) {
            $keys[] = LockKey::paymentCallbackChannelTrade(
                $callback->channel->value,
                $callback->channelRefundNo,
            );
        }

        return new PaymentCallbackLockKeyDto(
            primaryKey: $keys[0],
            candidates: array_values(array_unique($keys)),
        );
    }

    /**
     * @param callable(): mixed $callback
     */
    public function withinLock(ParsedPaymentCallbackDto $parsed, callable $callback): mixed
    {
        $lockKeys = $this->buildLockKeys($parsed);

        try {
            return $this->lockService->withLock(
                $lockKeys->primaryKey,
                30,
                static fn () => $callback(),
            );
        } catch (LockUnavailableException) {
            return $callback();
        }
    }
}
