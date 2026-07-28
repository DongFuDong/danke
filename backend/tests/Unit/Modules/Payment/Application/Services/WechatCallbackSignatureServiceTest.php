<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Payment\Application\Services;

use App\Modules\Payment\Application\Services\WechatCallbackSignatureService;
use PHPUnit\Framework\TestCase;

class WechatCallbackSignatureServiceTest extends TestCase
{
    public function test_sign_and_verify_accepts_valid_payload(): void
    {
        $service = new WechatCallbackSignatureService();
        $payload = [
            'out_trade_no' => 'OUT-1001',
            'transaction_id' => 'WX-2002',
            'amount' => '66.00',
            'occurred_at' => '2030-06-10 10:05:00',
        ];

        $signedPayload = $payload + [
            'sign' => $service->sign($payload),
        ];

        $this->assertTrue($service->verify($signedPayload));
    }

    public function test_verify_rejects_payload_without_signature(): void
    {
        $service = new WechatCallbackSignatureService();

        $this->assertFalse($service->verify([
            'out_trade_no' => 'OUT-1001',
            'transaction_id' => 'WX-2002',
            'amount' => '66.00',
        ]));
    }

    public function test_verify_rejects_tampered_payload(): void
    {
        $service = new WechatCallbackSignatureService();
        $payload = [
            'refund_no' => 'RF-1001',
            'refund_id' => 'WX-RF-2002',
            'refund_amount' => '66.00',
        ];

        $signedPayload = $payload + [
            'sign' => $service->sign($payload),
        ];
        $signedPayload['refund_amount'] = '65.00';

        $this->assertFalse($service->verify($signedPayload));
    }
}
