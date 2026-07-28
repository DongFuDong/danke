<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderOperationLogRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderOperationLog;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentOrderOperationLogRepository implements OrderOperationLogRepository
{
    public function save(OrderOperationLog $log): OrderOperationLog
    {
        $payload = [
            'operation_no' => $log->operationNo,
            'order_no' => $log->orderNo,
            'operation_type' => $log->operationType,
            'operator_type' => $log->operatorType,
            'operator_id' => $log->operatorId,
            'payload' => $log->payload !== null ? json_encode($log->payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'meta' => $log->meta !== null ? json_encode($log->meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'occurred_at' => $log->occurredAt->format('Y-m-d H:i:s'),
            'updated_at' => now(),
        ];

        if ($log->id === null) {
            $payload['created_at'] = now();
            DB::table('order_operation_logs')->insert($payload);
        } else {
            DB::table('order_operation_logs')
                ->where('id', $log->id)
                ->update($payload);
        }

        $row = DB::table('order_operation_logs')
            ->where('operation_no', $log->operationNo)
            ->first();

        return $row ? $this->mapLog($row) : $log;
    }

    public function listByOrderNo(string $orderNo): array
    {
        return DB::table('order_operation_logs')
            ->where('order_no', $orderNo)
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): OrderOperationLog => $this->mapLog($row))
            ->all();
    }

    private function mapLog(object $row): OrderOperationLog
    {
        return new OrderOperationLog(
            id: (int) $row->id,
            operationNo: (string) $row->operation_no,
            orderNo: (string) $row->order_no,
            operationType: (string) $row->operation_type,
            operatorType: (string) $row->operator_type,
            operatorId: $row->operator_id !== null ? (int) $row->operator_id : null,
            occurredAt: new DateTimeImmutable((string) $row->occurred_at),
            payload: is_string($row->payload) ? json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR) : null,
            meta: is_string($row->meta) ? json_decode($row->meta, true, 512, JSON_THROW_ON_ERROR) : null,
        );
    }
}
