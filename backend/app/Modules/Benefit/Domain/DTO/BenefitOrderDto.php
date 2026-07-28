<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\DTO;

use App\Modules\Benefit\Domain\Enums\BenefitOrderStatus;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use DateTimeImmutable;

final readonly class BenefitOrderDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public string $benefitOrderNo,
        public int $userId,
        public BenefitType $benefitType,
        public BenefitOrderStatus $status = BenefitOrderStatus::DRAFT,
        public ?int $templateId = null,
        public ?string $sourceType = null,
        public ?string $sourceId = null,
        public ?string $sourceNo = null,
        public ?string $sourceChannel = null,
        public string $grantStatus = 'pending',
        public ?string $paymentOrderNo = null,
        public ?string $paymentTransactionNo = null,
        public ?string $outTradeNo = null,
        public ?string $thirdChannelType = null,
        public ?string $thirdVoucherCode = null,
        public ?string $thirdVerifyId = null,
        public ?int $grantedBenefitId = null,
        public int $franchiseeId = 0,
        public ?int $storeId = null,
        public ?string $operatorType = null,
        public ?int $operatorId = null,
        public ?string $idempotencyKey = null,
        public ?DateTimeImmutable $paidAt = null,
        public array $metadata = [],
    ) {
    }
}
