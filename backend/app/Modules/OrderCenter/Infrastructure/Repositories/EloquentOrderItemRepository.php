<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderItemRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderItem;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentOrderItemRepository implements OrderItemRepository
{
    public function saveMany(array $items): array
    {
        $saved = [];

        foreach ($items as $item) {
            $payload = [
                'order_no' => $item->orderNo,
                'item_type' => $item->itemType,
                'resource_id' => $item->resourceId,
                'resource_name' => $item->resourceName,
                'room_id' => $item->roomId,
                'start_at' => $item->startAt?->format('Y-m-d H:i:s'),
                'end_at' => $item->endAt?->format('Y-m-d H:i:s'),
                'quantity' => $item->quantity,
                'unit_price' => number_format((float) $item->unitPrice, 2, '.', ''),
                'line_amount' => number_format((float) $item->lineAmount, 2, '.', ''),
                'source_channel' => $item->sourceChannel,
                'price_snapshot' => $item->priceSnapshot !== null ? json_encode($item->priceSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                'meta' => $item->meta !== null ? json_encode($item->meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                'updated_at' => now(),
            ];

            if ($item->id === null) {
                $payload['created_at'] = now();
                $id = DB::table('order_items')->insertGetId($payload);
            } else {
                DB::table('order_items')
                    ->where('id', $item->id)
                    ->update($payload);
                $id = $item->id;
            }

            $row = DB::table('order_items')->where('id', $id)->first();
            if ($row !== null) {
                $saved[] = $this->mapItem($row);
            }
        }

        return $saved;
    }

    public function listByOrderNo(string $orderNo): array
    {
        return DB::table('order_items')
            ->where('order_no', $orderNo)
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): OrderItem => $this->mapItem($row))
            ->all();
    }

    private function mapItem(object $row): OrderItem
    {
        return new OrderItem(
            id: (int) $row->id,
            orderNo: (string) $row->order_no,
            itemType: (string) $row->item_type,
            resourceId: $row->resource_id !== null ? (int) $row->resource_id : null,
            resourceName: (string) ($row->resource_name ?? ''),
            quantity: (int) ($row->quantity ?? 1),
            unitPrice: (float) ($row->unit_price ?? 0),
            lineAmount: (float) ($row->line_amount ?? 0),
            meta: is_string($row->meta) ? json_decode($row->meta, true, 512, JSON_THROW_ON_ERROR) : null,
            roomId: $row->room_id !== null ? (int) $row->room_id : null,
            startAt: $row->start_at !== null ? new DateTimeImmutable((string) $row->start_at) : null,
            endAt: $row->end_at !== null ? new DateTimeImmutable((string) $row->end_at) : null,
            sourceChannel: $row->source_channel !== null ? (string) $row->source_channel : null,
            priceSnapshot: is_string($row->price_snapshot) ? json_decode($row->price_snapshot, true, 512, JSON_THROW_ON_ERROR) : null,
        );
    }
}
