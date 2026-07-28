<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderEventRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderEvent;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentOrderEventRepository implements OrderEventRepository
{
    public function save(OrderEvent $event): OrderEvent
    {
        $payload = [
            'event_no' => $event->eventNo,
            'order_no' => $event->orderNo,
            'event_name' => $event->eventName,
            'payload' => $event->payload !== null ? json_encode($event->payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'meta' => $event->meta !== null ? json_encode($event->meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'occurred_at' => $event->occurredAt->format('Y-m-d H:i:s'),
            'updated_at' => now(),
        ];

        if ($event->id === null) {
            $payload['created_at'] = now();
            DB::table('order_events')->insert($payload);
        } else {
            DB::table('order_events')
                ->where('id', $event->id)
                ->update($payload);
        }

        $row = DB::table('order_events')
            ->where('event_no', $event->eventNo)
            ->first();

        return $row ? $this->mapEvent($row) : $event;
    }

    public function listByOrderNo(string $orderNo): array
    {
        return DB::table('order_events')
            ->where('order_no', $orderNo)
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): OrderEvent => $this->mapEvent($row))
            ->all();
    }

    private function mapEvent(object $row): OrderEvent
    {
        return new OrderEvent(
            id: (int) $row->id,
            orderNo: (string) $row->order_no,
            eventName: (string) $row->event_name,
            occurredAt: new DateTimeImmutable((string) $row->occurred_at),
            payload: is_string($row->payload) ? json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR) : null,
            meta: is_string($row->meta) ? json_decode($row->meta, true, 512, JSON_THROW_ON_ERROR) : null,
            eventNo: $row->event_no !== null ? (string) $row->event_no : null,
        );
    }
}
