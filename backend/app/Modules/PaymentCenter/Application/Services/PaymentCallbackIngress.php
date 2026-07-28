<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackIngressDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackProcessingResultDto;
use App\Modules\PaymentCenter\Domain\Gateways\PaymentCallbackParserInterface;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCompensationStatus;
use App\Modules\PaymentCenter\Domain\Enums\PaymentProcessStage;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentCenterException;

class PaymentCallbackIngress
{
    /**
     * @param list<PaymentCallbackParserInterface>|null $parsers
     */
    public function __construct(
        private readonly PaymentCallbackAppService $appService,
        private readonly PaymentCallbackLogService $logService,
        private readonly PaymentCallbackLockService $lockService,
        private readonly ?array $parsers = null,
    ) {
    }

    public function ingress(PaymentCallbackIngressDto $ingress): PaymentCallbackProcessingResultDto
    {
        $parsed = $this->parserFor($ingress)->parse($ingress);
        $this->logService->createIngressLog($parsed);

        try {
            $result = $this->lockService->withinLock(
                $parsed,
                fn () => $this->appService->handle($parsed),
            );

            if (! $result instanceof PaymentCallbackProcessingResultDto) {
                $result = new PaymentCallbackProcessingResultDto(
                    accepted: true,
                    wasReplayed: false,
                    processStage: PaymentProcessStage::COMPLETED,
                    compensationStatus: PaymentCompensationStatus::NOT_REQUIRED,
                );
            }

            $this->logService->markProcessed($parsed, $result);

            return $result;
        } catch (PaymentCenterException $exception) {
            $result = new PaymentCallbackProcessingResultDto(
                accepted: false,
                wasReplayed: false,
                processStage: PaymentProcessStage::MANUAL_ACTION_REQUIRED,
                compensationStatus: PaymentCompensationStatus::FAILED,
                result: ['message' => $exception->getMessage()],
                validationSteps: [],
                publishedEvents: [],
                needsReconcile: true,
                needsManualAction: true,
                retryCount: 1,
            );

            $this->appService->scheduleCompensation($parsed, $exception->getMessage());
            $this->logService->markProcessed($parsed, $result, 1);

            return $result;
        }
    }

    private function parserFor(PaymentCallbackIngressDto $ingress): PaymentCallbackParserInterface
    {
        foreach ($this->parsers() as $parser) {
            if ($parser->channelCode() === $ingress->channel) {
                return $parser;
            }
        }

        throw new \InvalidArgumentException(sprintf(
            'Payment callback parser for channel "%s" is not configured.',
            $ingress->channel->value,
        ));
    }

    /**
     * @return list<PaymentCallbackParserInterface>
     */
    private function parsers(): array
    {
        return $this->parsers ?? [
            new \App\Modules\PaymentCenter\Infrastructure\Gateways\WechatPaymentCallbackParser(),
            new \App\Modules\PaymentCenter\Infrastructure\Gateways\HuifuPaymentCallbackParser(),
            new \App\Modules\PaymentCenter\Infrastructure\Gateways\FuyouPaymentCallbackParser(),
            new \App\Modules\PaymentCenter\Infrastructure\Gateways\BalancePaymentCallbackParser(),
            new \App\Modules\PaymentCenter\Infrastructure\Gateways\CashPaymentCallbackParser(),
        ];
    }
}
