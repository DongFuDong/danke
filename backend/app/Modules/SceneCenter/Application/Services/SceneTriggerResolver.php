<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\Booking\Domain\Events\BookingCancelled;
use App\Modules\Booking\Domain\Events\BookingExpired;
use App\Modules\Booking\Domain\Events\BookingNearStart;
use App\Modules\Booking\Domain\Events\BookingStartDue;
use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Modules\Order\Domain\Events\OrderFinishConfirmed;
use App\Modules\Order\Domain\Events\OrderRenewed;
use App\Modules\Order\Domain\Events\OrderRoomChanged;
use App\Modules\Order\Domain\Events\OrderStarted;
use App\Modules\Room\Domain\Events\CleaningFinished;
use App\Modules\Room\Domain\Events\CleaningStarted;
use App\Modules\SceneCenter\Domain\Contracts\SceneTemplateInterface;
use App\Modules\SceneCenter\Domain\DTO\SceneTriggerContext;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Enums\SceneCodes;

class SceneTriggerResolver
{
    /**
     * @var array<string, SceneTemplateInterface>
     */
    private array $templatesByCode = [];

    /**
     * @param iterable<SceneTemplateInterface> $templates
     */
    public function __construct(
        iterable $templates,
    ) {
        foreach ($templates as $template) {
            foreach ($template->supportedSceneCodes() as $sceneCode) {
                $this->templatesByCode[$sceneCode] = $template;
            }
        }
    }

    /**
     * @return array{scene: Scene, version_id: int, actions: list<SceneAction>, context: SceneTriggerContext}|null
     */
    public function resolve(object $event): ?array
    {
        $sceneCode = $this->resolveSceneCode($event);
        if ($sceneCode === null) {
            return null;
        }

        $context = $this->buildContext($sceneCode, $event);

        $template = $this->templatesByCode[$sceneCode] ?? null;
        if ($template !== null) {
            return [
                'scene' => $template->scene($sceneCode),
                'version_id' => $template->versionId($sceneCode),
                'actions' => $template->actions($sceneCode),
                'context' => $context,
            ];
        }

        return [
            'scene' => new Scene(
                id: null,
                sceneCode: $sceneCode,
                sceneName: str_replace('_', ' ', $sceneCode),
                subjectType: $context->subjectType,
                description: 'Synthetic scene skeleton created by SceneTriggerResolver.',
            ),
            'version_id' => 0,
            'actions' => [],
            'context' => $context,
        ];
    }

    private function resolveSceneCode(object $event): ?string
    {
        return match ($event::class) {
            OrderStarted::class => SceneCodes::START_ROOM_SCENE,
            OrderCompleted::class, OrderFinishConfirmed::class => SceneCodes::END_ROOM_SCENE,
            OrderRenewed::class => SceneCodes::MAINTAIN_RUNNING_SCENE,
            OrderRoomChanged::class => SceneCodes::TRANSFER_ROOM_SCENE,
            BookingNearStart::class, BookingStartDue::class => SceneCodes::PREHEAT_AIRCON_SCENE,
            BookingCancelled::class, BookingExpired::class => SceneCodes::CANCEL_PREHEAT_SCENE,
            CleaningStarted::class => SceneCodes::CLEANING_ENTRY_SCENE,
            CleaningFinished::class => SceneCodes::CLEANING_EXIT_SCENE,
            default => null,
        };
    }

    private function buildContext(string $sceneCode, object $event): SceneTriggerContext
    {
        $payload = get_object_vars($event);

        return new SceneTriggerContext(
            triggerEventCode: class_basename($event),
            sceneCode: $sceneCode,
            subjectType: $this->subjectType($event),
            subjectId: $this->subjectId($event),
            storeId: isset($payload['storeId']) && is_numeric($payload['storeId']) ? (int) $payload['storeId'] : (isset($payload['context']['store_id']) && is_numeric($payload['context']['store_id']) ? (int) $payload['context']['store_id'] : null),
            roomId: isset($payload['roomId']) && is_numeric($payload['roomId']) ? (int) $payload['roomId'] : (isset($payload['context']['room_id']) && is_numeric($payload['context']['room_id']) ? (int) $payload['context']['room_id'] : null),
            orderId: isset($payload['orderId']) && is_numeric($payload['orderId']) ? (int) $payload['orderId'] : null,
            bookingId: isset($payload['bookingId']) && is_numeric($payload['bookingId']) ? (int) $payload['bookingId'] : null,
            actorType: 'system',
            requestSource: 'scene_center',
            requestSourceNo: class_basename($event) . ':' . $this->subjectId($event),
            dedupeKey: strtolower($sceneCode . ':' . class_basename($event) . ':' . $this->subjectId($event)),
            context: is_array($payload['context'] ?? null) ? $payload['context'] : [],
        );
    }

    private function subjectType(object $event): string
    {
        return match (true) {
            $event instanceof OrderStarted,
            $event instanceof OrderCompleted,
            $event instanceof OrderFinishConfirmed,
            $event instanceof OrderRenewed,
            $event instanceof OrderRoomChanged => 'ORDER',
            $event instanceof BookingNearStart,
            $event instanceof BookingStartDue,
            $event instanceof BookingCancelled,
            $event instanceof BookingExpired => 'BOOKING',
            default => 'ROOM',
        };
    }

    private function subjectId(object $event): ?string
    {
        $payload = get_object_vars($event);

        return isset($payload['orderNo']) ? (string) $payload['orderNo']
            : (isset($payload['reservationNo']) ? (string) $payload['reservationNo']
            : (isset($payload['roomId']) ? (string) $payload['roomId']
            : null));
    }
}
