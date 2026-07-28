<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Config;

use App\Modules\System\Application\Services\SystemConfigRuntimeService;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Repository\PaymentChannelConfigRepositoryInterface;

class ConfigPaymentChannelConfigRepository implements PaymentChannelConfigRepositoryInterface
{
    /**
     * @param array<string, mixed>|null $config
     */
    public function __construct(
        private readonly ?array $config = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getChannelConfig(PaymentChannel $channel): array
    {
        $channels = $this->readConfigRoot()['channels'] ?? [];
        $config = $channels[$channel->value] ?? [];

        return is_array($config) ? $config : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function readConfigRoot(): array
    {
        $config = $this->config;

        if ($config === null && function_exists('config')) {
            $loaded = config('payment_center', []);
            $config = is_array($loaded) ? $loaded : [];
        }

        if (!is_array($config)) {
            $config = [];
        }

        if (function_exists('app')) {
            try {
                /** @var SystemConfigRuntimeService $runtimeService */
                $runtimeService = app(SystemConfigRuntimeService::class);
                $config = $runtimeService->mergePaymentCenterConfig($config);
            } catch (\Throwable) {
                // Keep config-file fallback when runtime overrides are unavailable.
            }
        }

        return $config;
    }
}
