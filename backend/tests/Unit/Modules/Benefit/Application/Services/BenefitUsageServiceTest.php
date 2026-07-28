<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Application\Services\BenefitTemplateService;
use App\Modules\Benefit\Application\Services\BenefitUsageService;
use App\Modules\Benefit\Application\Services\MemberBenefitService;
use App\Modules\Benefit\Domain\DTO\BenefitTemplateDto;
use App\Modules\Benefit\Domain\DTO\BenefitUseRequestDto;
use App\Modules\Benefit\Domain\Enums\BenefitTemplateStatus;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use App\Modules\Benefit\Domain\Enums\MemberBenefitStatus;
use App\Modules\Benefit\Infrastructure\Providers\FakeBenefitProvider;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class BenefitUsageServiceTest extends TestCase
{
    public function test_template_and_owned_benefit_are_split_tables_in_service_flow(): void
    {
        $templateRepository = new InMemoryBenefitTemplateRepository();
        $memberBenefitRepository = new InMemoryMemberBenefitRepository();
        $usageLogRepository = new InMemoryBenefitUsageLogRepository();

        $templateService = new BenefitTemplateService($templateRepository);
        $memberBenefitService = new MemberBenefitService($memberBenefitRepository);
        $provider = new FakeBenefitProvider();

        $template = $templateService->create(
            new BenefitTemplateDto(
                id: null,
                templateNo: 'TPL-1001',
                benefitType: BenefitType::MEMBER_CARD,
                name: 'Annual Member Card',
                status: BenefitTemplateStatus::ACTIVE,
                ruleSnapshot: [
                    'deduct_mode' => 'times',
                ],
                validFrom: new DateTimeImmutable('2026-06-03 00:00:00'),
                validUntil: new DateTimeImmutable('2027-06-02 23:59:59'),
            )
        );

        $granted = $memberBenefitService->grant(
            $provider->grant(
                $template,
                userId: 7001,
                context: [
                    'benefit_no' => 'MBF-7001-0001',
                    'quantity' => 12,
                    'source_order_no' => 'BFO-7001-0001',
                ],
            )
        );

        $this->assertNotNull($template->id);
        $this->assertNotNull($granted->id);
        $this->assertSame($template->id, $granted->templateId);
        $this->assertSame('TPL-1001', $template->templateNo);
        $this->assertSame('MBF-7001-0001', $granted->benefitNo);
        $this->assertNotSame($template->templateNo, $granted->benefitNo);
        $this->assertSame(12, $granted->remainingQuantity);
    }

    public function test_usage_service_is_the_only_entry_that_deducts_and_logs_usage(): void
    {
        $templateRepository = new InMemoryBenefitTemplateRepository();
        $memberBenefitRepository = new InMemoryMemberBenefitRepository();
        $usageLogRepository = new InMemoryBenefitUsageLogRepository();

        $templateService = new BenefitTemplateService($templateRepository);
        $memberBenefitService = new MemberBenefitService($memberBenefitRepository);
        $usageService = new BenefitUsageService(
            $memberBenefitService,
            $usageLogRepository,
        );
        $provider = new FakeBenefitProvider();

        $template = $templateService->create(
            new BenefitTemplateDto(
                id: null,
                templateNo: 'TPL-2001',
                benefitType: BenefitType::COUPON,
                name: '50 Yuan Coupon',
                status: BenefitTemplateStatus::ACTIVE,
            )
        );

        $granted = $memberBenefitService->grant(
            $provider->grant(
                $template,
                userId: 8001,
                context: [
                    'benefit_no' => 'MBF-8001-0001',
                    'quantity' => 1,
                ],
            )
        );

        $log = $usageService->use(
            new BenefitUseRequestDto(
                usageNo: 'BUG-8001-0001',
                benefitNo: $granted->benefitNo,
                quantity: 1,
                sourceModule: 'order',
                sourceType: 'checkout',
                sourceId: 90001,
                sourceNo: 'ORD-90001',
                idempotencyKey: 'order-benefit-use:ORD-90001',
                operatorType: 'system',
                remark: 'Order module consumes benefit through BenefitUsageService.',
                occurredAt: new DateTimeImmutable('2026-06-03 10:30:00'),
            )
        );

        $updatedBenefit = $memberBenefitService->findByBenefitNo($granted->benefitNo);

        $this->assertNotNull($updatedBenefit);
        $this->assertSame(1, count($usageLogRepository->all()));
        $this->assertSame(1, $log->beforeBalance);
        $this->assertSame(0, $log->afterBalance);
        $this->assertSame('order', $log->sourceModule);
        $this->assertSame(0, $updatedBenefit?->remainingQuantity);
        $this->assertSame(MemberBenefitStatus::USED_UP, $updatedBenefit?->status);
    }
}
