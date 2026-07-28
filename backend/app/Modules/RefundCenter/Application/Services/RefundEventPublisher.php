<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Events\RefundApproved;
use App\Modules\RefundCenter\Domain\Events\RefundFailed;
use App\Modules\RefundCenter\Domain\Events\RefundRejected;
use App\Modules\RefundCenter\Domain\Events\RefundRequested;
use App\Modules\RefundCenter\Domain\Events\RefundSucceeded;

class RefundEventPublisher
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

    public function publishRequested(RefundRequested $event): void
    {
        ($this->dispatcher)($event);
    }

    public function publishApproved(RefundApproved $event): void
    {
        ($this->dispatcher)($event);
    }

    public function publishRejected(RefundRejected $event): void
    {
        ($this->dispatcher)($event);
    }

    public function publishSucceeded(RefundSucceeded $event): void
    {
        ($this->dispatcher)($event);
    }

    public function publishFailed(RefundFailed $event): void
    {
        ($this->dispatcher)($event);
    }
}
