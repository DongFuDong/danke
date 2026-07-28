<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Services;

use Illuminate\Support\Facades\Http;

final class OfficialAccountMessageService
{
    public function __construct(
        private readonly OfficialAccountTokenService $tokenService,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function sendTemplateMessage(string $openid, string $templateId, array $data, ?string $url = null): array
    {
        $tokenResult = $this->tokenService->getAccessToken();
        if (! ($tokenResult['ok'] ?? false)) {
            return [
                'ok' => false,
                'status' => 'skipped',
                'reason' => $tokenResult['reason'] ?? 'official_account_token_unavailable',
                'request_payload' => [
                    'touser' => $openid,
                    'template_id' => $templateId,
                    'url' => $url,
                    'data' => $data,
                ],
                'response_payload' => $tokenResult['response_payload'] ?? null,
            ];
        }

        $requestPayload = [
            'touser' => $openid,
            'template_id' => $templateId,
            'data' => $data,
        ];

        if (is_string($url) && trim($url) !== '') {
            $requestPayload['url'] = trim($url);
        }

        try {
            $response = Http::timeout(10)
                ->post('https://api.weixin.qq.com/cgi-bin/message/template/send?access_token=' . $tokenResult['token'], $requestPayload);
        } catch (\Throwable $exception) {
            return [
                'ok' => false,
                'status' => 'failed',
                'reason' => 'official_account_send_request_failed',
                'request_payload' => $requestPayload,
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

        $ok = (int) ($payload['errcode'] ?? -1) === 0;

        return [
            'ok' => $ok,
            'status' => $ok ? 'sent' : 'failed',
            'reason' => $ok ? null : 'official_account_send_failed',
            'request_payload' => $requestPayload,
            'response_payload' => $payload,
        ];
    }
}
