<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Entities;

final readonly class Scene
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        public ?int $id,
        public string $sceneCode,
        public string $sceneName,
        public string $sceneType = 'EVENT_DRIVEN',
        public string $scopeType = 'ROOM',
        public string $subjectType = 'ORDER',
        public string $status = 'ACTIVE',
        public string $description = '',
        public array $config = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'scene_code' => $this->sceneCode,
            'scene_name' => $this->sceneName,
            'scene_type' => $this->sceneType,
            'scope_type' => $this->scopeType,
            'subject_type' => $this->subjectType,
            'status' => $this->status,
            'description' => $this->description,
            'config' => $this->config,
        ];
    }
}
