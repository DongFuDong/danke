<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

class WechatCallbackSignatureService
{
    /**
     * @param array<string, mixed> $payload
     */
    public function verify(array $payload): bool
    {
        $signature = $this->extractSignature($payload);

        if ($signature === null || $signature === '') {
            return false;
        }

        return hash_equals($this->sign($payload), $signature);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function sign(array $payload): string
    {
        return hash_hmac('sha256', $this->canonicalPayload($payload), $this->secret());
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractSignature(array $payload): ?string
    {
        foreach (['signature', 'sign'] as $key) {
            if (isset($payload[$key]) && is_string($payload[$key]) && $payload[$key] !== '') {
                return $payload[$key];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function canonicalPayload(array $payload): string
    {
        unset($payload['signature'], $payload['sign']);
        ksort($payload);

        $pairs = [];

        foreach ($payload as $key => $value) {
            if ($value === null || is_array($value)) {
                continue;
            }

            $pairs[] = sprintf('%s=%s', $key, (string) $value);
        }

        return implode('&', $pairs);
    }

    private function secret(): string
    {
        return (string) env('SUPEREGGSHELL_WECHAT_CALLBACK_SECRET', 'supereggshell-wechat-secret');
    }
}
