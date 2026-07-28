<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\BenefitTemplateRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitTemplateDto;

class InMemoryBenefitTemplateRepository implements BenefitTemplateRepositoryInterface
{
    /**
     * @var array<string, BenefitTemplateDto>
     */
    private array $templates = [];

    private int $nextId = 1;

    public function findByTemplateNo(string $templateNo): ?BenefitTemplateDto
    {
        return $this->templates[$templateNo] ?? null;
    }

    public function create(BenefitTemplateDto $template): BenefitTemplateDto
    {
        $persisted = new BenefitTemplateDto(
            id: $this->nextId++,
            templateNo: $template->templateNo,
            benefitType: $template->benefitType,
            name: $template->name,
            status: $template->status,
            ruleSnapshot: $template->ruleSnapshot,
            validFrom: $template->validFrom,
            validUntil: $template->validUntil,
            legacyCardId: $template->legacyCardId,
        );

        $this->templates[$persisted->templateNo] = $persisted;

        return $persisted;
    }
}
