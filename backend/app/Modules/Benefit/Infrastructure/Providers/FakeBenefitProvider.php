<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Infrastructure\Providers;

use App\Modules\Benefit\Domain\Contracts\BenefitProviderInterface;
use App\Modules\Benefit\Domain\DTO\BenefitUseRequestDto;
use App\Modules\Benefit\Domain\DTO\BenefitUsageLogDto;
use App\Modules\Benefit\Domain\DTO\BenefitTemplateDto;
use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;
use App\Modules\Benefit\Domain\Enums\BenefitActionType;
use App\Modules\Benefit\Domain\Enums\MemberBenefitStatus;

class FakeBenefitProvider implements BenefitProviderInterface
{
    public function grant(BenefitTemplateDto $template, int $userId, array $context = []): MemberBenefitDto
    {
        $quantity = (int) ($context['quantity'] ?? 1);
        $benefitNo = (string) ($context['benefit_no'] ?? sprintf('MBF-%d-%d', $userId, $template->id ?? 0));

        return new MemberBenefitDto(
            id: $context['id'] ?? null,
            benefitNo: $benefitNo,
            templateId: $template->id,
            userId: $userId,
            benefitType: $template->benefitType,
            name: $template->name,
            status: MemberBenefitStatus::ACTIVE,
            totalQuantity: $quantity,
            remainingQuantity: $quantity,
            validFrom: $template->validFrom,
            validUntil: $template->validUntil,
            sourceOrderNo: $context['source_order_no'] ?? null,
            sourceType: $context['source_type'] ?? null,
            sourceId: isset($context['source_id']) ? (string) $context['source_id'] : null,
            sourceNo: $context['source_no'] ?? null,
            franchiseeId: (int) ($context['franchisee_id'] ?? 0),
            storeId: isset($context['store_id']) ? (int) $context['store_id'] : null,
            thirdChannelType: $context['third_channel_type'] ?? null,
            thirdVoucherCode: $context['third_voucher_code'] ?? null,
            thirdVerifyId: $context['third_verify_id'] ?? null,
            thirdPayload: (array) ($context['third_payload'] ?? []),
            ruleSnapshot: $template->ruleSnapshot,
            legacyCardId: $template->legacyCardId,
        );
    }

    public function use(MemberBenefitDto $memberBenefit, BenefitUseRequestDto $request): BenefitUsageLogDto
    {
        $afterBalance = max(0, $memberBenefit->remainingQuantity - $request->quantity);

        return new BenefitUsageLogDto(
            id: null,
            usageNo: $request->usageNo,
            memberBenefitId: $memberBenefit->id ?? 0,
            benefitNo: $memberBenefit->benefitNo,
            templateId: $memberBenefit->templateId,
            userId: $memberBenefit->userId,
            actionType: BenefitActionType::USE,
            quantity: $request->quantity,
            beforeBalance: $memberBenefit->remainingQuantity,
            afterBalance: $afterBalance,
            sourceModule: $request->sourceModule,
            sourceType: $request->sourceType,
            sourceId: $request->sourceId,
            sourceNo: $request->sourceNo,
            idempotencyKey: $request->idempotencyKey,
            operatorType: $request->operatorType,
            operatorId: $request->operatorId,
            remark: $request->remark,
            occurredAt: $request->occurredAt,
        );
    }
}
