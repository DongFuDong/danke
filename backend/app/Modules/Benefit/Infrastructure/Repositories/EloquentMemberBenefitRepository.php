<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Infrastructure\Repositories;

use App\Modules\Benefit\Domain\Contracts\MemberBenefitRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use App\Modules\Benefit\Domain\Enums\MemberBenefitStatus;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentMemberBenefitRepository implements MemberBenefitRepositoryInterface
{
    public function findByBenefitNo(string $benefitNo): ?MemberBenefitDto
    {
        $record = DB::table('member_benefits')
            ->where('benefit_no', $benefitNo)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(MemberBenefitDto $memberBenefit): MemberBenefitDto
    {
        $id = (int) DB::table('member_benefits')->insertGetId([
            'benefit_no' => $memberBenefit->benefitNo,
            'template_id' => $memberBenefit->templateId,
            'user_id' => $memberBenefit->userId,
            'benefit_type' => $memberBenefit->benefitType->value,
            'source_type' => $memberBenefit->sourceType,
            'source_id' => $memberBenefit->sourceId,
            'source_no' => $memberBenefit->sourceNo,
            'franchisee_id' => $memberBenefit->franchiseeId,
            'store_id' => $memberBenefit->storeId,
            'name' => $memberBenefit->name,
            'status' => $memberBenefit->status->value,
            'total_quantity' => $memberBenefit->totalQuantity,
            'remaining_quantity' => $memberBenefit->remainingQuantity,
            'valid_from' => $memberBenefit->validFrom?->format('Y-m-d H:i:s'),
            'valid_until' => $memberBenefit->validUntil?->format('Y-m-d H:i:s'),
            'source_order_no' => $memberBenefit->sourceOrderNo,
            'third_channel_type' => $memberBenefit->thirdChannelType,
            'third_voucher_code' => $memberBenefit->thirdVoucherCode,
            'third_verify_id' => $memberBenefit->thirdVerifyId,
            'third_payload' => json_encode($memberBenefit->thirdPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'rule_snapshot' => json_encode($memberBenefit->ruleSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'legacy_card_id' => $memberBenefit->legacyCardId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new MemberBenefitDto(
            id: $id,
            benefitNo: $memberBenefit->benefitNo,
            templateId: $memberBenefit->templateId,
            userId: $memberBenefit->userId,
            benefitType: $memberBenefit->benefitType,
            name: $memberBenefit->name,
            status: $memberBenefit->status,
            totalQuantity: $memberBenefit->totalQuantity,
            remainingQuantity: $memberBenefit->remainingQuantity,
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

    public function update(MemberBenefitDto $memberBenefit): MemberBenefitDto
    {
        DB::table('member_benefits')
            ->where('id', $memberBenefit->id)
            ->update([
                'status' => $memberBenefit->status->value,
                'total_quantity' => $memberBenefit->totalQuantity,
                'remaining_quantity' => $memberBenefit->remainingQuantity,
                'valid_from' => $memberBenefit->validFrom?->format('Y-m-d H:i:s'),
                'valid_until' => $memberBenefit->validUntil?->format('Y-m-d H:i:s'),
                'source_order_no' => $memberBenefit->sourceOrderNo,
                'source_type' => $memberBenefit->sourceType,
                'source_id' => $memberBenefit->sourceId,
                'source_no' => $memberBenefit->sourceNo,
                'franchisee_id' => $memberBenefit->franchiseeId,
                'store_id' => $memberBenefit->storeId,
                'third_channel_type' => $memberBenefit->thirdChannelType,
                'third_voucher_code' => $memberBenefit->thirdVoucherCode,
                'third_verify_id' => $memberBenefit->thirdVerifyId,
                'third_payload' => json_encode($memberBenefit->thirdPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'rule_snapshot' => json_encode($memberBenefit->ruleSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'legacy_card_id' => $memberBenefit->legacyCardId,
                'updated_at' => now(),
            ]);

        return $memberBenefit;
    }

    private function mapRecord(object $record): MemberBenefitDto
    {
        return new MemberBenefitDto(
            id: (int) $record->id,
            benefitNo: (string) $record->benefit_no,
            templateId: $record->template_id !== null ? (int) $record->template_id : null,
            userId: (int) $record->user_id,
            benefitType: BenefitType::from((string) $record->benefit_type),
            name: (string) $record->name,
            status: MemberBenefitStatus::from((string) $record->status),
            totalQuantity: (int) $record->total_quantity,
            remainingQuantity: (int) $record->remaining_quantity,
            validFrom: $record->valid_from !== null ? new DateTimeImmutable((string) $record->valid_from) : null,
            validUntil: $record->valid_until !== null ? new DateTimeImmutable((string) $record->valid_until) : null,
            sourceOrderNo: $record->source_order_no !== null ? (string) $record->source_order_no : null,
            sourceType: $record->source_type !== null ? (string) $record->source_type : null,
            sourceId: $record->source_id !== null ? (string) $record->source_id : null,
            sourceNo: $record->source_no !== null ? (string) $record->source_no : null,
            franchiseeId: (int) $record->franchisee_id,
            storeId: $record->store_id !== null ? (int) $record->store_id : null,
            thirdChannelType: $record->third_channel_type !== null ? (string) $record->third_channel_type : null,
            thirdVoucherCode: $record->third_voucher_code !== null ? (string) $record->third_voucher_code : null,
            thirdVerifyId: $record->third_verify_id !== null ? (string) $record->third_verify_id : null,
            thirdPayload: $record->third_payload !== null ? (array) json_decode((string) $record->third_payload, true) : [],
            ruleSnapshot: $record->rule_snapshot !== null ? (array) json_decode((string) $record->rule_snapshot, true) : [],
            legacyCardId: $record->legacy_card_id !== null ? (int) $record->legacy_card_id : null,
        );
    }
}
