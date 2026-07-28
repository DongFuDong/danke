<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Application\Services;

use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponGatewayInterface;
use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponLogRepositoryInterface;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponLogDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use App\Modules\ThirdParty\Coupon\Domain\Events\ThirdPartyCouponConsumed;
use App\Modules\ThirdParty\Coupon\Domain\Enums\ThirdPartyCouponActionType;
use Illuminate\Contracts\Events\Dispatcher;

class ThirdPartyCouponService
{
    public function __construct(
        private readonly ThirdPartyCouponGatewayInterface $thirdPartyCouponGateway,
        private readonly ThirdPartyCouponLogRepositoryInterface $thirdPartyCouponLogRepository,
        private readonly Dispatcher $eventDispatcher,
    ) {
    }

    public function verify(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        $existing = $this->thirdPartyCouponLogRepository->findSuccessfulAction(
            $request->channelType,
            $request->voucherCode,
            $request->verifyId,
            ThirdPartyCouponActionType::VERIFY,
        );

        if ($existing !== null) {
            return $existing;
        }

        $result = $this->thirdPartyCouponGateway->verify($request);

        $this->thirdPartyCouponLogRepository->create(
            $this->buildLog(
                request: $request,
                result: $result,
                actionType: ThirdPartyCouponActionType::VERIFY,
            )
        );

        return $result;
    }

    public function consume(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        $existing = $this->thirdPartyCouponLogRepository->findSuccessfulAction(
            $request->channelType,
            $request->voucherCode,
            $request->verifyId,
            ThirdPartyCouponActionType::CONSUME,
        );

        if ($existing !== null) {
            return $existing;
        }

        $result = $this->thirdPartyCouponGateway->consume($request);

        $this->thirdPartyCouponLogRepository->create(
            $this->buildLog(
                request: $request,
                result: $result,
                actionType: ThirdPartyCouponActionType::CONSUME,
            )
        );

        if ($result->successful) {
            $this->eventDispatcher->dispatch(new ThirdPartyCouponConsumed(
                channelType: $result->channelType,
                voucherCode: $result->voucherCode,
                verifyId: $result->verifyId,
                userId: $request->userId,
                storeId: $request->storeId,
                sourceRequestNo: $request->requestNo,
                amount: $result->amount,
                title: $result->title,
                rawPayload: $result->rawPayload,
            ));
        }

        return $result;
    }

    public function query(ThirdPartyCouponQueryRequestDto $request): ThirdPartyCouponResultDto
    {
        $result = $this->thirdPartyCouponGateway->query($request);

        $this->thirdPartyCouponLogRepository->create(
            new ThirdPartyCouponLogDto(
                id: null,
                logNo: sprintf('TPC-LOG-%s-query', $request->requestNo),
                channelType: $request->channelType,
                actionType: ThirdPartyCouponActionType::QUERY,
                requestNo: $request->requestNo,
                voucherCode: $request->voucherCode,
                verifyId: $result->verifyId,
                userId: $request->userId,
                storeId: $request->storeId,
                successful: $result->successful,
                status: $result->status,
                message: $result->message,
                rawRequest: [
                    'request_no' => $request->requestNo,
                    'voucher_code' => $request->voucherCode,
                    'verify_id' => $request->verifyId,
                ],
                rawResponse: $result->rawPayload,
                occurredAt: $result->occurredAt,
            )
        );

        return $result;
    }

    private function buildLog(
        ThirdPartyCouponRequestDto $request,
        ThirdPartyCouponResultDto $result,
        ThirdPartyCouponActionType $actionType,
    ): ThirdPartyCouponLogDto {
        return new ThirdPartyCouponLogDto(
            id: null,
            logNo: sprintf('TPC-LOG-%s-%s', $request->requestNo, strtolower($actionType->value)),
            channelType: $request->channelType,
            actionType: $actionType,
            requestNo: $request->requestNo,
            voucherCode: $request->voucherCode,
            verifyId: $result->verifyId,
            userId: $request->userId,
            storeId: $request->storeId,
            successful: $result->successful,
            status: $result->status,
            message: $result->message,
            rawRequest: [
                'request_no' => $request->requestNo,
                'voucher_code' => $request->voucherCode,
                'verify_id' => $request->verifyId,
                'amount' => $request->amount,
            ],
            rawResponse: $result->rawPayload,
            occurredAt: $result->occurredAt,
        );
    }
}
