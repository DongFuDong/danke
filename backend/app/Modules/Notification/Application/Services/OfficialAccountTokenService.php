<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class OfficialAccountTokenService
{
    public function __construct(
        private readonly OfficialAccountConfigService $configService,
    ) {
    }

    /**
     * @return array{ok: bool, token: string|null, reason: string|null, response_payload: array<string, mixed>|null}
     */
    public function getAccessToken(): array
    {
        if (! $this->configService->enabled()) {
            return [
                'ok' => false,
                'token' => null,
                'reason' => 'official_account_disabled',
                'response_payload' => null,
            ];
        }

        $appId = $this->configService->appId();
        $appSecret = $this->configService->appSecret();

        if ($appId === '' || $appSecret === '') {
            return [
                'ok' => false,
                'token' => null,
                'reason' => 'official_account_config_incomplete',
                'response_payload' => null,
            ];
        }

        $cacheKey = 'official_account_access_token:' . md5($appId);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return [
                'ok' => true,
                'token' => $cached,
                'reason' => null,
                'response_payload' => null,
            ];
        }

        try {
            $response = Http::timeout(10)->get('https://api.weixin.qq.com/cgi-bin/token', [
                'grant_type' => 'client_credential',
                'appid' => $appId,
                'secret' => $appSecret,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('official account token request failed', [
                'app_id' => $appId,
                'message' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'token' => null,
                'reason' => 'official_account_token_request_failed',
                'response_payload' => ['message' => $exception->getMessage()],
            ];
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            $payload = [
                'raw' => $response->body(),
                'http_status' => $response->status(),
            ];
        }

        $accessToken = trim((string) ($payload['access_token'] ?? ''));
        if ($accessToken === '') {
            return [
                'ok' => false,
                'token' => null,
                'reason' => 'official_account_token_response_invalid',
                'response_payload' => $payload,
            ];
        }

        $ttl = max(
            60,
            min(
                $this->configService->tokenCacheTtlSeconds(),
                max(60, ((int) ($payload['expires_in'] ?? 7200)) - 120)
            )
        );

        Cache::put($cacheKey, $accessToken, $ttl);

        return [
            'ok' => true,
            'token' => $accessToken,
            'reason' => null,
            'response_payload' => $payload,
        ];
    }
}
