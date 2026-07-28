<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Infrastructure\Providers;

use App\Modules\Billing\Domain\Contracts\RefundAmountCalculatorInterface;
use App\Modules\RefundCenter\Application\Services\RefundEventPublisher;
use App\Modules\RefundCenter\Application\Services\RefundEvidenceService;
use App\Modules\RefundCenter\Application\Services\RefundExecutionService;
use App\Modules\RefundCenter\Application\Services\RefundOperationLogService;
use App\Modules\RefundCenter\Application\Services\RefundOrderService;
use App\Modules\RefundCenter\Application\Services\RefundPolicyService;
use App\Modules\RefundCenter\Application\Services\RefundQueryService;
use App\Modules\RefundCenter\Application\Services\RefundResultSyncService;
use App\Modules\RefundCenter\Application\Services\RefundReviewService;
use App\Modules\RefundCenter\Domain\StateMachines\RefundStateMachine;
use App\Modules\Settlement\Application\Services\PlaceholderRefundReleasePrecheckService;
use App\Modules\Settlement\Domain\Contracts\RefundReleasePrecheckInterface;
use App\Shared\Support\Idempotency\IdempotencyService;
use Illuminate\Support\ServiceProvider;

class RefundCenterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            RefundReleasePrecheckInterface::class,
            PlaceholderRefundReleasePrecheckService::class,
        );

        $this->app->singleton(RefundStateMachine::class);
        $this->app->singleton(RefundEventPublisher::class);
        $this->app->singleton(RefundOperationLogService::class);
        $this->app->singleton(RefundEvidenceService::class);
        $this->app->singleton(RefundPolicyService::class);
        $this->app->singleton(RefundQueryService::class);

        $this->app->singleton(RefundOrderService::class, function ($app): RefundOrderService {
            return new RefundOrderService(
                amountCalculator: $app->make(RefundAmountCalculatorInterface::class),
                policyService: $app->make(RefundPolicyService::class),
                operationLogService: $app->make(RefundOperationLogService::class),
                eventPublisher: $app->make(RefundEventPublisher::class),
            );
        });

        $this->app->singleton(RefundReviewService::class, function ($app): RefundReviewService {
            return new RefundReviewService(
                stateMachine: $app->make(RefundStateMachine::class),
                operationLogService: $app->make(RefundOperationLogService::class),
                eventPublisher: $app->make(RefundEventPublisher::class),
            );
        });

        $this->app->singleton(RefundExecutionService::class, function ($app): RefundExecutionService {
            return new RefundExecutionService(
                stateMachine: $app->make(RefundStateMachine::class),
                operationLogService: $app->make(RefundOperationLogService::class),
                eventPublisher: $app->make(RefundEventPublisher::class),
                refundReleasePrecheck: $app->make(RefundReleasePrecheckInterface::class),
            );
        });

        $this->app->singleton(RefundResultSyncService::class, function ($app): RefundResultSyncService {
            return new RefundResultSyncService(
                refundOrderService: $app->make(RefundOrderService::class),
                refundReviewService: $app->make(RefundReviewService::class),
                refundExecutionService: $app->make(RefundExecutionService::class),
                idempotencyService: $app->make(IdempotencyService::class),
            );
        });
    }
}
