<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\CreatePaymentOrderDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\DTO\WriteOffLineDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Infrastructure\Config\ConfigPaymentChannelConfigRepository;
use App\Modules\PaymentCenter\Repository\PaymentChannelConfigRepositoryInterface;
use App\Shared\ValueObjects\Money;

abstract class AbstractPlaceholderGateway
{
    public function __construct(
        private readonly ?PaymentChannelConfigRepositoryInterface $configRepository = null,
    ) {
    }

    public function verifySignature(PaymentCallbackDto $callback): bool
    {
        return $callback->signature !== 'invalid-signature';
    }

    /**
     * @return array<string, mixed>
     */
    protected function channelConfig(PaymentChannel $channel): array
    {
        return $this->configRepository()?->getChannelConfig($channel) ?? [];
    }

    protected function placeholderPaymentResult(
        PaymentChannel $channel,
        string $paymentOrderNo,
        string $businessNo,
        PaymentScene $scene,
        Money $amount,
        ?string $transactionNo = null,
        ?string $message = null,
        array $metadata = [],
    ): PaymentResultDto {
        return new PaymentResultDto(
            successful: false,
            paymentOrderNo: $paymentOrderNo,
            businessNo: $businessNo,
            scene: $scene,
            status: PaymentStatus::PENDING,
            channel: $channel,
            requestedAmount: $amount,
            paidAmount: Money::zero($amount->currency),
            transactionNo: $transactionNo,
            channelTradeNo: null,
            message: $message ?? 'Placeholder gateway result.',
            metadata: $metadata + ['channel_config' => $this->channelConfig($channel)],
        );
    }

    protected function configRepository(): PaymentChannelConfigRepositoryInterface
    {
        return $this->configRepository ?? new ConfigPaymentChannelConfigRepository();
    }

    protected function placeholderWriteOffResult(WriteOffLineDto $dto, string $message): PaymentResultDto
    {
        $amount = $dto->amount ?? Money::zero();

        return new PaymentResultDto(
            successful: false,
            paymentOrderNo: 'WRITEOFF-' . $dto->businessNo,
            businessNo: $dto->businessNo,
            scene: $dto->scene,
            status: PaymentStatus::PENDING,
            channel: $dto->channel,
            requestedAmount: $amount,
            paidAmount: Money::zero($amount->currency),
            message: $message,
            metadata: $dto->metadata + ['channel_config' => $this->channelConfig($dto->channel)],
        );
    }
}
