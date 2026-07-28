<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\DTO\BenefitOrderDto;
use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;
use App\Modules\Benefit\Domain\Enums\BenefitOrderStatus;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use App\Modules\Benefit\Domain\Enums\MemberBenefitStatus;
use App\Modules\ThirdParty\Coupon\Domain\Events\ThirdPartyCouponConsumed;

class BenefitGrantService
{
    public function __construct(
        private readonly MemberBenefitService $memberBenefitService,
        private readonly BenefitOrderService $benefitOrderService,
    ) {
    }

    public function grantFromThirdPartyCoupon(ThirdPartyCouponConsumed $event): MemberBenefitDto
    {
        $benefitNo = $this->buildBenefitNo($event);
        $existingBenefit = $this->memberBenefitService->findByBenefitNo($benefitNo);

        if ($existingBenefit !== null) {
            return $existingBenefit;
        }

        $benefitOrderNo = $this->buildBenefitOrderNo($event);

        $benefit = $this->memberBenefitService->grant(
            new MemberBenefitDto(
                id: null,
                benefitNo: $benefitNo,
                templateId: null,
                userId: $event->userId,
                benefitType: BenefitType::THIRD_PARTY_COUPON,
                name: $event->title ?? 'Third-party coupon benefit',
                status: MemberBenefitStatus::ACTIVE,
                totalQuantity: 1,
                remainingQuantity: 1,
                sourceOrderNo: $benefitOrderNo,
                sourceType: 'third_party_verify',
                sourceId: $event->verifyId ?? $event->voucherCode,
                sourceNo: $event->sourceRequestNo,
                franchiseeId: 0,
                storeId: $event->storeId,
                thirdChannelType: $event->channelType,
                thirdVoucherCode: $event->voucherCode,
                thirdVerifyId: $event->verifyId,
                thirdPayload: $event->rawPayload,
                ruleSnapshot: [
                    'grant_scene' => 'third_party_coupon_consume',
                    'channel_type' => $event->channelType,
                ],
            )
        );

        if ($this->benefitOrderService->findByOrderNo($benefitOrderNo) === null) {
            $this->benefitOrderService->create(
                new BenefitOrderDto(
                    id: null,
                    benefitOrderNo: $benefitOrderNo,
                    userId: $event->userId,
                    benefitType: BenefitType::THIRD_PARTY_COUPON,
                    status: BenefitOrderStatus::GRANTED,
                    sourceType: 'third_party_verify',
                    sourceId: $event->verifyId ?? $event->voucherCode,
                    sourceNo: $event->sourceRequestNo,
                    sourceChannel: 'third_party',
                    grantStatus: 'success',
                    thirdChannelType: $event->channelType,
                    thirdVoucherCode: $event->voucherCode,
                    thirdVerifyId: $event->verifyId,
                    grantedBenefitId: $benefit->id,
                    franchiseeId: 0,
                    storeId: $event->storeId,
                    operatorType: 'system',
                    idempotencyKey: sprintf('benefit-grant:%s', $benefitNo),
                    metadata: [
                        'amount' => $event->amount,
                        'title' => $event->title,
                        'raw_payload' => $event->rawPayload,
                    ],
                )
            );
        }

        return $benefit;
    }

    private function buildBenefitNo(ThirdPartyCouponConsumed $event): string
    {
        return sprintf(
            'MBF-TP-%s',
            strtoupper(substr(sha1(implode('|', [
                $event->channelType,
                $event->voucherCode,
                $event->verifyId ?? '',
                (string) $event->userId,
            ])), 0, 20))
        );
    }

    private function buildBenefitOrderNo(ThirdPartyCouponConsumed $event): string
    {
        return sprintf(
            'BFO-TP-%s',
            strtoupper(substr(sha1(implode('|', [
                $event->channelType,
                $event->voucherCode,
                $event->verifyId ?? '',
                $event->sourceRequestNo,
            ])), 0, 20))
        );
    }
}
