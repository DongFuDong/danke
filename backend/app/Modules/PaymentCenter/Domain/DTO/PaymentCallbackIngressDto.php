<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;

final readonly class PaymentCallbackIngressDto
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     * @param array<string, mixed> $query
     * @param array<string, mixed> $routeContext
     */
    public function __construct(
        public PaymentChannel $channel,
        public array $payload,
        public array $headers = [],
        public array $query = [],
        public array $routeContext = [],
        public ?string $rawBody = null,
        public bool $legacyBridge = false,
        public ?string $bridgeSource = null,
    ) {
    }
}
