<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\DTO;

final readonly class SceneTriggerContext
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $triggerEventCode,
        public string $sceneCode,
        public string $subjectType,
        public ?string $subjectId = null,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $orderId = null,
        public ?int $bookingId = null,
        public string $actorType = 'system',
        public ?int $actorId = null,
        public ?string $roleCode = null,
        public string $requestSource = 'scene_center',
        public string $requestSourceNo = '',
        public string $dedupeKey = '',
        public array $context = [],
    ) {
    }
}
