<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Payment\Infrastructure\Providers;

use App\Modules\Payment\Application\Services\PaymentApplicationService;
use App\Modules\Payment\Domain\Gateways\ChannelGateway;
use App\Modules\Payment\Domain\Gateways\MoneyChannelGateway;
use App\Modules\Payment\Domain\Gateways\RefundGateway;
use App\Modules\Payment\Domain\Gateways\WriteOffChannelGateway;
use App\Modules\Payment\Infrastructure\Gateways\FakePaymentGateway;
use App\Modules\Payment\Infrastructure\Gateways\FakeRefundGateway;
use Tests\TestCase;

class PaymentGatewayServiceProviderTest extends TestCase
{
    public function test_testing_environment_defaults_to_fake_payment_gateway(): void
    {
        $this->assertTrue($this->app->environment('testing'));

        $moneyGateway = $this->app->make(MoneyChannelGateway::class);
        $channelGateway = $this->app->make(ChannelGateway::class);
        $writeOffGateway = $this->app->make(WriteOffChannelGateway::class);
        $refundGateway = $this->app->make(RefundGateway::class);
        $service = $this->app->make(PaymentApplicationService::class);

        $this->assertInstanceOf(FakePaymentGateway::class, $moneyGateway);
        $this->assertInstanceOf(FakePaymentGateway::class, $channelGateway);
        $this->assertInstanceOf(FakePaymentGateway::class, $writeOffGateway);
        $this->assertInstanceOf(FakeRefundGateway::class, $refundGateway);
        $this->assertSame('fake_payment', $service->overview()['default_money_gateway']);
    }
}
