<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Contracts;

use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;

interface RefundChannelExecutorInterface
{
    public function channelType(): RefundChannelType;

    public function execute(RefundOrder $refundOrder, RefundExecutionDto $dto): RefundChannelRecord;
}
