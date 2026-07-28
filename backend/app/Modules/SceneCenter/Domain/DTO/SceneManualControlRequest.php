<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\DTO;

final readonly class SceneManualControlRequest
{
    /**
     * @param array<string, mixed> $businessPayload
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $roleCode,
        public string $actorType,
        public ?int $actorId,
        public string $targetSelectorCode,
        public string $commandType,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?int $bookingId = null,
        public ?string $sceneCode = null,
        public array $businessPayload = [],
        public array $context = [],
    ) {
    }
}
