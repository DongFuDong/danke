<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Infrastructure\Config;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Infrastructure\Config\ConfigPaymentChannelConfigRepository;
use PHPUnit\Framework\TestCase;

class ConfigPaymentChannelConfigRepositoryTest extends TestCase
{
    public function test_config_reader_returns_channel_specific_configuration_without_business_side_direct_reads(): void
    {
        $repository = new ConfigPaymentChannelConfigRepository([
            'channels' => [
                'wechat' => [
                    'merchant_id' => 'wx-merchant-1',
                    'notify_url' => 'https://example.test/wechat/callback',
                ],
                'meituan_voucher' => [
                    'service_id' => 'mt-service-1',
                ],
            ],
        ]);

        $wechatConfig = $repository->getChannelConfig(PaymentChannel::WECHAT);
        $voucherConfig = $repository->getChannelConfig(PaymentChannel::MEITUAN_VOUCHER);

        $this->assertSame('wx-merchant-1', $wechatConfig['merchant_id']);
        $this->assertSame('mt-service-1', $voucherConfig['service_id']);
    }
}
