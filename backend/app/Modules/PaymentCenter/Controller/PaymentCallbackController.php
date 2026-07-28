<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackIngress;
use App\Modules\PaymentCenter\Application\Services\LegacyCallbackBridgeService;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackIngressDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentCallbackController extends Controller
{
    public function __construct(
        private readonly PaymentCallbackIngress $callbackIngress,
        private readonly LegacyCallbackBridgeService $legacyBridgeService,
    ) {
    }

    public function ingress(Request $request, string $channel): JsonResponse
    {
        $result = $this->callbackIngress->ingress(new PaymentCallbackIngressDto(
            channel: $this->resolveChannel($channel),
            payload: $request->all(),
            headers: $this->normalizeHeaders($request->headers->all()),
            query: $request->query(),
            routeContext: ['channel' => $channel],
            rawBody: $request->getContent(),
        ));

        return ApiResponse::success($result->toArray(), 'callback accepted', 202);
    }

    public function bridgeNotify(Request $request, string $channel): JsonResponse
    {
        $result = $this->legacyBridgeService->bridge(
            source: 'notify',
            channel: $this->resolveChannel($channel),
            payload: $request->all(),
            headers: $this->normalizeHeaders($request->headers->all()),
            query: $request->query(),
            rawBody: $request->getContent(),
        );

        return ApiResponse::success($result->toArray(), 'legacy notify bridged', 202);
    }

    public function bridgeNotifyfy(Request $request, string $channel): JsonResponse
    {
        $result = $this->legacyBridgeService->bridge(
            source: 'notifyfy',
            channel: $this->resolveChannel($channel),
            payload: $request->all(),
            headers: $this->normalizeHeaders($request->headers->all()),
            query: $request->query(),
            rawBody: $request->getContent(),
        );

        return ApiResponse::success($result->toArray(), 'legacy notifyfy bridged', 202);
    }

    private function resolveChannel(string $channel): PaymentChannel
    {
        $resolved = PaymentChannel::tryFrom(strtolower($channel))
            ?? throw new \InvalidArgumentException(sprintf('Unsupported callback channel "%s".', $channel));

        if (! $resolved->isMoneyChannel()) {
            throw new \InvalidArgumentException(sprintf(
                'Payment callback only accepts money channels. "%s" should use the write-off compensation chain.',
                $channel,
            ));
        }

        return $resolved;
    }

    /**
     * @param array<string, array<int, string>|string> $headers
     * @return array<string, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $key => $value) {
            $normalized[$key] = is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
        }

        return $normalized;
    }
}
