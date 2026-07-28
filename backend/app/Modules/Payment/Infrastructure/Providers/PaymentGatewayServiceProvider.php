<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure\Providers;

use App\Modules\Payment\Application\Services\OrderPaymentService;
use App\Modules\Payment\Application\Services\PaymentCallbackService;
use App\Modules\Payment\Application\Services\RefundManagementService;
use App\Modules\Payment\Application\Services\WechatCallbackSignatureService;
use App\Modules\Payment\Domain\Contracts\PaymentCallbackLogRepository;
use App\Modules\Payment\Domain\Contracts\RefundTransactionRepository as RefundTransactionRepositoryContract;
use App\Modules\Payment\Domain\Gateways\ChannelGateway;
use App\Modules\Payment\Domain\Gateways\MoneyChannelGateway;
use App\Modules\Payment\Domain\Gateways\PaymentGateway;
use App\Modules\Payment\Domain\Gateways\RefundGateway;
use App\Modules\Payment\Domain\Gateways\WriteOffChannelGateway;
use App\Modules\Payment\Domain\Contracts\PaymentTransactionRepository as PaymentTransactionRepositoryContract;
use App\Modules\Payment\Controller\AdminRefundController;
use App\Modules\Payment\Controller\OrderPaymentController;
use App\Modules\Payment\Controller\WechatCallbackController;
use App\Modules\Payment\Infrastructure\Gateways\FakePaymentGateway;
use App\Modules\Payment\Infrastructure\Gateways\FakeRefundGateway;
use App\Modules\Payment\Infrastructure\Gateways\FuyouPayGateway;
use App\Modules\Payment\Infrastructure\Gateways\HuifuPayGateway;
use App\Modules\Payment\Infrastructure\Repositories\EloquentPaymentCallbackLogRepository;
use App\Modules\Payment\Infrastructure\Repositories\EloquentPaymentTransactionRepository;
use App\Modules\Payment\Infrastructure\Repositories\EloquentRefundTransactionRepository;
use App\Modules\Payment\Infrastructure\Gateways\WechatPayGateway;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class PaymentGatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WechatPayGateway::class);
        $this->app->singleton(FuyouPayGateway::class);
        $this->app->singleton(HuifuPayGateway::class);
        $this->app->singleton(FakePaymentGateway::class);
        $this->app->singleton(FakeRefundGateway::class);
        $this->app->bind(PaymentTransactionRepositoryContract::class, EloquentPaymentTransactionRepository::class);
        $this->app->bind(RefundTransactionRepositoryContract::class, EloquentRefundTransactionRepository::class);
        $this->app->bind(PaymentCallbackLogRepository::class, EloquentPaymentCallbackLogRepository::class);

        $this->app->bind(PaymentGateway::class, function ($app) {
            if ($app->environment('testing')) {
                return $app->make(FakePaymentGateway::class);
            }

            return $app->make(WechatPayGateway::class);
        });

        $this->app->bind(MoneyChannelGateway::class, function ($app) {
            return $app->make(PaymentGateway::class);
        });

        $this->app->bind(ChannelGateway::class, function ($app) {
            return $app->make(MoneyChannelGateway::class);
        });

        $this->app->bind(WriteOffChannelGateway::class, function ($app) {
            return $app->make(FakePaymentGateway::class);
        });

        $this->app->bind(RefundGateway::class, function ($app) {
            if ($app->environment('testing')) {
                return $app->make(FakeRefundGateway::class);
            }

            return new class ($app->make(PaymentGateway::class)) implements RefundGateway {
                public function __construct(
                    private readonly PaymentGateway $paymentGateway,
                ) {
                }

                public function gatewayCode(): string
                {
                    return $this->paymentGateway->channelCode();
                }

                public function requestRefund(\App\Modules\Payment\Domain\DTO\RefundRequestDto $request): \App\Modules\Payment\Domain\DTO\RefundResultDto
                {
                    return $this->paymentGateway->refund($request);
                }

                public function queryRefund(\App\Modules\Payment\Domain\DTO\RefundQueryDto $request): \App\Modules\Payment\Domain\DTO\RefundResultDto
                {
                    return $this->paymentGateway->queryRefund($request);
                }
            };
        });

        $this->app->singleton(WechatCallbackSignatureService::class);
        $this->app->singleton(OrderPaymentService::class);
        $this->app->singleton(PaymentCallbackService::class);
        $this->app->singleton(RefundManagementService::class);
    }

    public function boot(): void
    {
        Route::middleware('api')
            ->prefix('api/user/orders')
            ->as('api.user.orders.')
            ->group(function (): void {
                Route::post('/{orderNo}/pay', [OrderPaymentController::class, 'store'])
                    ->name('pay');
            });

        Route::middleware('api')
            ->prefix('api/callback/wechat')
            ->as('api.callback.wechat.')
            ->group(function (): void {
                Route::post('/pay', [WechatCallbackController::class, 'pay'])->name('pay');
                Route::post('/refund', [WechatCallbackController::class, 'refund'])->name('refund');
            });

        Route::middleware('api')
            ->prefix('api/admin/orders')
            ->as('api.admin.orders.')
            ->group(function (): void {
                Route::post('/{orderNo}/refunds', [AdminRefundController::class, 'store'])
                    ->name('refunds.store');
            });
    }
}
