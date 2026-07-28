<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\ThirdParty\Coupon\Application\Services;

use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponLogRepositoryInterface;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponLogDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use App\Modules\ThirdParty\Coupon\Domain\Enums\ThirdPartyCouponActionType;

class InMemoryThirdPartyCouponLogRepository implements ThirdPartyCouponLogRepositoryInterface
{
    /**
     * @var array<int, ThirdPartyCouponLogDto>
     */
    private array $logs = [];

    private int $nextId = 1;

    public function create(ThirdPartyCouponLogDto $log): ThirdPartyCouponLogDto
    {
        $persisted = new ThirdPartyCouponLogDto(
            id: $this->nextId++,
            logNo: $log->logNo,
            channelType: $log->channelType,
            actionType: $log->actionType,
            requestNo: $log->requestNo,
            voucherCode: $log->voucherCode,
            verifyId: $log->verifyId,
            userId: $log->userId,
            storeId: $log->storeId,
            successful: $log->successful,
            status: $log->status,
            message: $log->message,
            rawRequest: $log->rawRequest,
            rawResponse: $log->rawResponse,
            occurredAt: $log->occurredAt,
        );

        $this->logs[] = $persisted;

        return $persisted;
    }

    public function findSuccessfulAction(
        string $channelType,
        string $voucherCode,
        ?string $verifyId,
        ThirdPartyCouponActionType $actionType,
    ): ?ThirdPartyCouponResultDto {
        foreach (array_reverse($this->logs) as $log) {
            if (
                $log->channelType === $channelType
                && $log->voucherCode === $voucherCode
                && $log->actionType === $actionType
                && $log->successful
                && ($verifyId === null || $verifyId === '' || $log->verifyId === $verifyId)
            ) {
                return new ThirdPartyCouponResultDto(
                    successful: $log->successful,
                    status: $log->status,
                    channelType: $log->channelType,
                    voucherCode: $log->voucherCode,
                    verifyId: $log->verifyId,
                    message: $log->message,
                    rawPayload: $log->rawResponse,
                    occurredAt: $log->occurredAt,
                );
            }
        }

        return null;
    }

    /**
     * @return array<int, ThirdPartyCouponLogDto>
     */
    public function all(): array
    {
        return $this->logs;
    }
}
