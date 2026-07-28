<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderStateLogRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderStateLog;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentOrderStateLogRepository implements OrderStateLogRepository
{
    public function save(OrderStateLog $log): OrderStateLog
    {
        $payload = [
            'log_no' => $log->logNo,
            'order_no' => $log->orderNo,
            'state_machine' => $log->stateMachine,
            'from_state' => $log->fromState,
            'to_state' => $log->toState,
            'action' => $log->action,
            'context' => $log->context !== null ? json_encode($log->context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'meta' => $log->meta !== null ? json_encode($log->meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'occurred_at' => $log->occurredAt->format('Y-m-d H:i:s'),
            'updated_at' => now(),
        ];

        if ($log->id === null) {
            $payload['created_at'] = now();
            DB::table('order_state_logs')->insert($payload);
        } else {
            DB::table('order_state_logs')
                ->where('id', $log->id)
                ->update($payload);
        }

        $row = DB::table('order_state_logs')
            ->where('log_no', $log->logNo)
            ->first();

        return $row ? $this->mapLog($row) : $log;
    }

    public function listByOrderNo(string $orderNo): array
    {
        return DB::table('order_state_logs')
            ->where('order_no', $orderNo)
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): OrderStateLog => $this->mapLog($row))
            ->all();
    }

    private function mapLog(object $row): OrderStateLog
    {
        return new OrderStateLog(
            id: (int) $row->id,
            logNo: (string) $row->log_no,
            orderNo: (string) $row->order_no,
            stateMachine: (string) $row->state_machine,
            fromState: (string) $row->from_state,
            toState: (string) $row->to_state,
            action: (string) $row->action,
            occurredAt: new DateTimeImmutable((string) $row->occurred_at),
            context: is_string($row->context) ? json_decode($row->context, true, 512, JSON_THROW_ON_ERROR) : null,
            meta: is_string($row->meta) ? json_decode($row->meta, true, 512, JSON_THROW_ON_ERROR) : null,
        );
    }
}
