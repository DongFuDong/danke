<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\BenefitUsageLogRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitUsageLogDto;
use App\Modules\Benefit\Domain\DTO\BenefitUseRequestDto;
use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;
use App\Modules\Benefit\Domain\Enums\BenefitActionType;
use App\Modules\Benefit\Domain\Enums\MemberBenefitStatus;
use InvalidArgumentException;

class BenefitUsageService
{
    public function __construct(
        private readonly MemberBenefitService $memberBenefitService,
        private readonly BenefitUsageLogRepositoryInterface $benefitUsageLogRepository,
    ) {
    }

    public function use(BenefitUseRequestDto $request): BenefitUsageLogDto
    {
        $existing = $this->benefitUsageLogRepository->findByIdempotencyKey(
            $request->idempotencyKey,
        );

        if ($existing !== null) {
            return $existing;
        }

        $memberBenefit = $this->memberBenefitService->findByBenefitNo($request->benefitNo);

        if ($memberBenefit === null) {
            throw new InvalidArgumentException(sprintf(
                'Member benefit "%s" does not exist.',
                $request->benefitNo,
            ));
        }

        $updatedBenefit = $this->consumeBenefit(
            $memberBenefit,
            $request->quantity,
        );

        $log = $this->benefitUsageLogRepository->create(
            new BenefitUsageLogDto(
                id: null,
                usageNo: $request->usageNo,
                memberBenefitId: $updatedBenefit->id ?? 0,
                benefitNo: $updatedBenefit->benefitNo,
                templateId: $updatedBenefit->templateId,
                userId: $updatedBenefit->userId,
                actionType: BenefitActionType::USE,
                quantity: $request->quantity,
                beforeBalance: $memberBenefit->remainingQuantity,
                afterBalance: $updatedBenefit->remainingQuantity,
                sourceModule: $request->sourceModule,
                sourceType: $request->sourceType,
                sourceId: $request->sourceId,
                sourceNo: $request->sourceNo,
                idempotencyKey: $request->idempotencyKey,
                operatorType: $request->operatorType,
                operatorId: $request->operatorId,
                remark: $request->remark,
                occurredAt: $request->occurredAt,
            )
        );

        $this->memberBenefitService->updateSnapshot($updatedBenefit);

        return $log;
    }

    private function consumeBenefit(MemberBenefitDto $memberBenefit, int $quantity): MemberBenefitDto
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Benefit usage quantity must be greater than zero.');
        }

        if ($memberBenefit->remainingQuantity < $quantity) {
            throw new InvalidArgumentException('Insufficient remaining benefit quantity.');
        }

        $afterBalance = $memberBenefit->remainingQuantity - $quantity;

        return new MemberBenefitDto(
            id: $memberBenefit->id,
            benefitNo: $memberBenefit->benefitNo,
            templateId: $memberBenefit->templateId,
            userId: $memberBenefit->userId,
            benefitType: $memberBenefit->benefitType,
            name: $memberBenefit->name,
            status: $afterBalance === 0 ? MemberBenefitStatus::USED_UP : $memberBenefit->status,
            totalQuantity: $memberBenefit->totalQuantity,
            remainingQuantity: $afterBalance,
            validFrom: $memberBenefit->validFrom,
            validUntil: $memberBenefit->validUntil,
            sourceOrderNo: $memberBenefit->sourceOrderNo,
            sourceType: $memberBenefit->sourceType,
            sourceId: $memberBenefit->sourceId,
            sourceNo: $memberBenefit->sourceNo,
            franchiseeId: $memberBenefit->franchiseeId,
            storeId: $memberBenefit->storeId,
            thirdChannelType: $memberBenefit->thirdChannelType,
            thirdVoucherCode: $memberBenefit->thirdVoucherCode,
            thirdVerifyId: $memberBenefit->thirdVerifyId,
            thirdPayload: $memberBenefit->thirdPayload,
            ruleSnapshot: $memberBenefit->ruleSnapshot,
            legacyCardId: $memberBenefit->legacyCardId,
        );
    }
}
