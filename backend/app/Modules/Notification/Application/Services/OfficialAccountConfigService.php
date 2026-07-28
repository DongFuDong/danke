<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Services;

use App\Modules\System\Application\Services\SystemConfigRuntimeService;

final class OfficialAccountConfigService
{
    public function __construct(
        private readonly SystemConfigRuntimeService $runtimeService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $base = config('official_account', []);
        $overrides = $this->runtimeService->overrides('official-account');
        $templates = (array) ($base['templates'] ?? []);

        foreach ($overrides as $key => $value) {
            if (str_starts_with((string) $key, 'templates.')) {
                $templates[substr((string) $key, 10)] = $value;
                continue;
            }

            $base[(string) $key] = $value;
        }

        $base['templates'] = $templates;

        return $base;
    }

    public function enabled(): bool
    {
        return (bool) ($this->all()['enabled'] ?? false);
    }

    public function appId(): string
    {
        return trim((string) ($this->all()['app_id'] ?? ''));
    }

    public function serviceId(): string
    {
        return trim((string) ($this->all()['service_id'] ?? ''));
    }

    public function appSecret(): string
    {
        return trim((string) ($this->all()['app_secret'] ?? ''));
    }

    public function tokenCacheTtlSeconds(): int
    {
        return max(60, (int) ($this->all()['token_cache_ttl_seconds'] ?? 7000));
    }

    public function templateId(string $scene): string
    {
        $templates = (array) ($this->all()['templates'] ?? []);

        return trim((string) ($templates[$scene] ?? ''));
    }
}
