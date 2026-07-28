<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Infrastructure\Repositories;

use App\Modules\Benefit\Domain\Contracts\BenefitUsageLogRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitUsageLogDto;
use App\Modules\Benefit\Domain\Enums\BenefitActionType;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentBenefitUsageLogRepository implements BenefitUsageLogRepositoryInterface
{
    public function findByIdempotencyKey(?string $idempotencyKey): ?BenefitUsageLogDto
    {
        if ($idempotencyKey === null || $idempotencyKey === '') {
            return null;
        }

        $record = DB::table('benefit_usage_logs')
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(BenefitUsageLogDto $log): BenefitUsageLogDto
    {
        $id = (int) DB::table('benefit_usage_logs')->insertGetId([
            'usage_no' => $log->usageNo,
            'member_benefit_id' => $log->memberBenefitId,
            'benefit_no' => $log->benefitNo,
            'template_id' => $log->templateId,
            'user_id' => $log->userId,
            'action_type' => $log->actionType->value,
            'quantity' => $log->quantity,
            'before_balance' => $log->beforeBalance,
            'after_balance' => $log->afterBalance,
            'source_module' => $log->sourceModule,
            'source_type' => $log->sourceType,
            'source_id' => $log->sourceId !== null ? (string) $log->sourceId : null,
            'source_no' => $log->sourceNo,
            'idempotency_key' => $log->idempotencyKey,
            'operator_type' => $log->operatorType,
            'operator_id' => $log->operatorId,
            'remark' => $log->remark,
            'occurred_at' => ($log->occurredAt ?? new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new BenefitUsageLogDto(
            id: $id,
            usageNo: $log->usageNo,
            memberBenefitId: $log->memberBenefitId,
            benefitNo: $log->benefitNo,
            templateId: $log->templateId,
            userId: $log->userId,
            actionType: $log->actionType,
            quantity: $log->quantity,
            beforeBalance: $log->beforeBalance,
            afterBalance: $log->afterBalance,
            sourceModule: $log->sourceModule,
            sourceType: $log->sourceType,
            sourceId: $log->sourceId,
            sourceNo: $log->sourceNo,
            idempotencyKey: $log->idempotencyKey,
            operatorType: $log->operatorType,
            operatorId: $log->operatorId,
            remark: $log->remark,
            occurredAt: $log->occurredAt,
        );
    }

    private function mapRecord(object $record): BenefitUsageLogDto
    {
        return new BenefitUsageLogDto(
            id: (int) $record->id,
            usageNo: (string) $record->usage_no,
            memberBenefitId: (int) $record->member_benefit_id,
            benefitNo: (string) $record->benefit_no,
            templateId: $record->template_id !== null ? (int) $record->template_id : null,
            userId: (int) $record->user_id,
            actionType: BenefitActionType::from((string) $record->action_type),
            quantity: (int) $record->quantity,
            beforeBalance: (int) $record->before_balance,
            afterBalance: (int) $record->after_balance,
            sourceModule: (string) $record->source_module,
            sourceType: (string) $record->source_type,
            sourceId: $record->source_id,
            sourceNo: $record->source_no !== null ? (string) $record->source_no : null,
            idempotencyKey: $record->idempotency_key !== null ? (string) $record->idempotency_key : null,
            operatorType: $record->operator_type !== null ? (string) $record->operator_type : null,
            operatorId: $record->operator_id !== null ? (int) $record->operator_id : null,
            remark: $record->remark !== null ? (string) $record->remark : null,
            occurredAt: $record->occurred_at !== null ? new DateTimeImmutable((string) $record->occurred_at) : null,
        );
    }
}
