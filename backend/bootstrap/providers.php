<?php

use App\Modules\Benefit\Infrastructure\Providers\BenefitServiceProvider;
use App\Modules\Billing\Infrastructure\Providers\BillingServiceProvider;
use App\Modules\DataAnalysis\Infrastructure\Providers\DataAnalysisServiceProvider;
use App\Modules\Device\Infrastructure\Providers\DeviceServiceProvider;
use App\Modules\Discount\Infrastructure\Providers\DiscountServiceProvider;
use App\Modules\Payment\Infrastructure\Providers\PaymentGatewayServiceProvider;
use App\Modules\PaymentCenter\Infrastructure\Providers\PaymentCenterServiceProvider;
use App\Modules\Points\Infrastructure\Providers\PointsServiceProvider;
use App\Modules\Reconciliation\Infrastructure\Providers\ReconciliationServiceProvider;
use App\Modules\RefundCenter\Infrastructure\Providers\RefundCenterServiceProvider;
use App\Modules\SceneCenter\Infrastructure\Providers\SceneCenterServiceProvider;
use App\Modules\Settlement\Infrastructure\Providers\SettlementServiceProvider;
use App\Modules\ThirdParty\Coupon\Infrastructure\Providers\ThirdPartyCouponServiceProvider;
use App\Modules\Wallet\Infrastructure\Providers\WalletServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\EventServiceProvider;
use App\Shared\Providers\ResponseServiceProvider;

return [
    \App\Modules\AdminConfig\Infrastructure\Providers\AdminConfigServiceProvider::class,
    \App\Modules\Content\Infrastructure\Providers\ContentServiceProvider::class,
    AppServiceProvider::class,
    EventServiceProvider::class,
    BenefitServiceProvider::class,
    BillingServiceProvider::class,
    DataAnalysisServiceProvider::class,
    DeviceServiceProvider::class,
    DiscountServiceProvider::class,
    PaymentGatewayServiceProvider::class,
    PaymentCenterServiceProvider::class,
    PointsServiceProvider::class,
    ReconciliationServiceProvider::class,
    RefundCenterServiceProvider::class,
    SceneCenterServiceProvider::class,
    SettlementServiceProvider::class,
    ThirdPartyCouponServiceProvider::class,
    WalletServiceProvider::class,
    ResponseServiceProvider::class,
];
