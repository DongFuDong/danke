<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Infrastructure\Repositories;

use App\Modules\Benefit\Domain\Contracts\BenefitTemplateRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitTemplateDto;
use App\Modules\Benefit\Domain\Enums\BenefitTemplateStatus;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentBenefitTemplateRepository implements BenefitTemplateRepositoryInterface
{
    public function findByTemplateNo(string $templateNo): ?BenefitTemplateDto
    {
        $record = DB::table('benefit_templates')
            ->where('template_no', $templateNo)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(BenefitTemplateDto $template): BenefitTemplateDto
    {
        $id = (int) DB::table('benefit_templates')->insertGetId([
            'template_no' => $template->templateNo,
            'benefit_type' => $template->benefitType->value,
            'name' => $template->name,
            'status' => $template->status->value,
            'rule_snapshot' => json_encode($template->ruleSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'valid_from' => $template->validFrom?->format('Y-m-d H:i:s'),
            'valid_until' => $template->validUntil?->format('Y-m-d H:i:s'),
            'legacy_card_id' => $template->legacyCardId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new BenefitTemplateDto(
            id: $id,
            templateNo: $template->templateNo,
            benefitType: $template->benefitType,
            name: $template->name,
            status: $template->status,
            ruleSnapshot: $template->ruleSnapshot,
            validFrom: $template->validFrom,
            validUntil: $template->validUntil,
            legacyCardId: $template->legacyCardId,
        );
    }

    private function mapRecord(object $record): BenefitTemplateDto
    {
        return new BenefitTemplateDto(
            id: (int) $record->id,
            templateNo: (string) $record->template_no,
            benefitType: BenefitType::from((string) $record->benefit_type),
            name: (string) $record->name,
            status: BenefitTemplateStatus::from((string) $record->status),
            ruleSnapshot: $record->rule_snapshot !== null ? (array) json_decode((string) $record->rule_snapshot, true) : [],
            validFrom: $record->valid_from !== null ? new DateTimeImmutable((string) $record->valid_from) : null,
            validUntil: $record->valid_until !== null ? new DateTimeImmutable((string) $record->valid_until) : null,
            legacyCardId: $record->legacy_card_id !== null ? (int) $record->legacy_card_id : null,
        );
    }
}
