<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Infrastructure\Gateways;

use App\Modules\MerchantAccount\Domain\Contracts\WechatSessionGatewayInterface;

class FakeWechatSessionGateway implements WechatSessionGatewayInterface
{
    /**
     * @return array<string, mixed>
     */
    public function exchangeCode(string $wechatCode): array
    {
        $normalizedCode = trim($wechatCode) !== '' ? trim($wechatCode) : 'empty-code';

        return [
            'openid' => sprintf('fake-openid-%s', $normalizedCode),
            'unionid' => sprintf('fake-unionid-%s', $normalizedCode),
            'session_key' => sprintf('fake-session-key-%s', $normalizedCode),
            'expires_in' => 7200,
            'provider' => 'fake_wechat_session_gateway',
        ];
    }
}
