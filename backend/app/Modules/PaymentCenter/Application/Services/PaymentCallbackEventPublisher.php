<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\Events\PaymentSucceeded;
use App\Modules\PaymentCenter\Domain\Events\RefundSucceeded;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentEventPublishException;

class PaymentCallbackEventPublisher
{
    /**
     * @var callable(object): void
     */
    private $dispatcher;

    public function __construct(?callable $dispatcher = null)
    {
        $this->dispatcher = $dispatcher ?? static function (object $event): void {
            if (function_exists('event')) {
                event($event);
            }
        };
    }

    public function publishPaymentSucceeded(PaymentSucceeded $event): string
    {
        return $this->dispatch($event, 'PaymentSucceeded');
    }

    public function publishRefundSucceeded(RefundSucceeded $event): string
    {
        return $this->dispatch($event, 'RefundSucceeded');
    }

    private function dispatch(object $event, string $label): string
    {
        try {
            ($this->dispatcher)($event);
        } catch (\Throwable $throwable) {
            throw new PaymentEventPublishException($throwable->getMessage(), (int) $throwable->getCode(), $throwable);
        }

        return $label;
    }
}
