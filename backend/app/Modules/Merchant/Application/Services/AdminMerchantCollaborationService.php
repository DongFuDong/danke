<?php

declare(strict_types=1);

namespace App\Modules\Merchant\Application\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminMerchantCollaborationService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters = []): array
    {
        $tasks = collect($this->cleaningTasks($filters)['items'] ?? []);
        $issues = collect($this->issues($filters)['items'] ?? []);
        $recoveries = collect($this->recoveryFlows($filters)['items'] ?? []);
        $cleaners = collect($this->cleaners($filters)['items'] ?? []);

        return [
            'summary' => [
                'open_issue_count' => $issues->whereIn('status', ['open', 'pending', 'processing'])->count(),
                'resolved_issue_count' => $issues->where('status', 'resolved')->count(),
                'pending_cleaning_count' => $tasks->where('task_status', 'pending')->count(),
                'in_progress_cleaning_count' => $tasks->where('task_status', 'in_progress')->count(),
                'overdue_cleaning_count' => $tasks->where('is_overdue', true)->count(),
                'room_recovery_anomaly_count' => $recoveries->where('healthy', false)->count(),
                'active_cleaner_count' => $cleaners->where('status', 'active')->count(),
                'tracked_store_count' => $recoveries->pluck('store_id')->filter()->unique()->count(),
            ],
            'store_operation_summary' => $this->storeOperationSummary($filters),
            'anomaly_highlights' => $this->anomalyHighlights($recoveries, $tasks, $issues),
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function cleaners(array $filters = []): array
    {
        if (! Schema::hasTable('merchant_users')) {
            return ['items' => [], 'meta' => ['total' => 0]];
        }

        $tasks = collect($this->cleaningTasks($filters)['items'] ?? []);
        $taskGroups = $tasks
            ->filter(fn (array $item): bool => ($item['assigned_cleaner_user_id'] ?? null) !== null)
            ->groupBy(fn (array $item): string => (string) $item['assigned_cleaner_user_id']);

        $query = DB::table('merchant_users')
            ->leftJoin('merchant_user_roles', function ($join): void {
                $join->on('merchant_user_roles.merchant_user_id', '=', 'merchant_users.id')
                    ->where('merchant_user_roles.status', '=', 'active');
            })
            ->leftJoin('merchant_roles', 'merchant_roles.id', '=', 'merchant_user_roles.role_id')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_users.default_store_id')
            ->select([
                'merchant_users.id',
                'merchant_users.display_name',
                'merchant_users.mobile',
                'merchant_users.status',
                'merchant_users.account_type_hint',
                'merchant_users.default_store_id',
                'stores.name as default_store_name',
                'merchant_roles.role_code',
                'merchant_roles.role_name',
            ])
            ->whereNull('merchant_users.deleted_at')
            ->where(function ($builder): void {
                $builder->where('merchant_roles.role_code', 'cleaner')
                    ->orWhere('merchant_users.account_type_hint', 'cleaner');
            })
            ->distinct();

        if (($filters['store_id'] ?? null) !== null && $filters['store_id'] !== '') {
            $query->where(function ($builder) use ($filters): void {
                $builder->where('merchant_users.default_store_id', (int) $filters['store_id'])
                    ->orWhere('merchant_user_roles.store_id', (int) $filters['store_id']);
            });
        }

        $items = $query
            ->orderBy('merchant_users.id')
            ->get()
            ->map(function (object $row) use ($taskGroups): array {
                $group = collect($taskGroups->get((string) $row->id, []));

                return [
                    'merchant_user_id' => (int) $row->id,
                    'display_name' => (string) $row->display_name,
                    'mobile' => $row->mobile !== null ? (string) $row->mobile : null,
                    'status' => (string) $row->status,
                    'role_code' => (string) ($row->role_code ?? 'cleaner'),
                    'role_name' => (string) ($row->role_name ?? 'Cleaner'),
                    'default_store_id' => $row->default_store_id !== null ? (int) $row->default_store_id : null,
                    'default_store_name' => $row->default_store_name !== null ? (string) $row->default_store_name : null,
                    'pending_task_count' => $group->where('task_status', 'pending')->count(),
                    'in_progress_task_count' => $group->where('task_status', 'in_progress')->count(),
                    'overdue_task_count' => $group->where('is_overdue', true)->count(),
                    'latest_task_room_name' => $group->sortByDesc('latest_recovery_at')->first()['room_name'] ?? null,
                    'latest_task_status' => $group->sortByDesc('latest_recovery_at')->first()['task_status_text'] ?? null,
                ];
            })
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => ['total' => count($items)],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function cleaningTasks(array $filters = []): array
    {
        if (! Schema::hasTable('room_status_projections') || ! Schema::hasTable('rooms')) {
            return ['items' => [], 'meta' => ['total' => 0]];
        }

        $waitCleanLog = $this->latestRoomLogSubQuery('WAIT_CLEAN');
        $cleaningLog = $this->latestRoomLogSubQuery('CLEANING');
        $finishedLog = $this->latestRoomLogSubQuery('IDLE', ['room_clean_finished']);

        $query = DB::table('room_status_projections')
            ->join('rooms', 'rooms.id', '=', 'room_status_projections.room_id')
            ->leftJoin('stores', 'stores.id', '=', 'room_status_projections.store_id')
            ->leftJoinSub($waitCleanLog, 'wait_clean_log', function ($join): void {
                $join->on('wait_clean_log.room_id', '=', 'room_status_projections.room_id');
            })
            ->leftJoinSub($cleaningLog, 'cleaning_log', function ($join): void {
                $join->on('cleaning_log.room_id', '=', 'room_status_projections.room_id');
            })
            ->leftJoinSub($finishedLog, 'finished_log', function ($join): void {
                $join->on('finished_log.room_id', '=', 'room_status_projections.room_id');
            })
            ->leftJoin('merchant_users as cleaner_user', 'cleaner_user.id', '=', 'cleaning_log.operator_id')
            ->leftJoin('orders as related_orders', function ($join): void {
                $join->on('related_orders.id', '=', 'room_status_projections.current_order_id')
                    ->orOn('related_orders.id', '=', 'wait_clean_log.current_order_id');
            })
            ->select([
                'room_status_projections.room_id',
                'room_status_projections.store_id',
                'room_status_projections.current_state',
                'room_status_projections.current_order_id',
                'room_status_projections.last_changed_at',
                'rooms.name as room_name',
                'stores.name as store_name',
                'related_orders.order_no',
                'wait_clean_log.occurred_at as wait_clean_at',
                'cleaning_log.occurred_at as cleaning_started_at',
                'finished_log.occurred_at as cleaning_finished_at',
                'cleaning_log.operator_id as assigned_cleaner_user_id',
                'cleaner_user.display_name as assigned_cleaner_name',
                'cleaner_user.mobile as assigned_cleaner_mobile',
            ])
            ->whereIn('room_status_projections.current_state', ['WAIT_CLEAN', 'CLEANING']);

        if (($filters['store_id'] ?? null) !== null && $filters['store_id'] !== '') {
            $query->where('room_status_projections.store_id', (int) $filters['store_id']);
        }

        $status = trim((string) ($filters['task_status'] ?? ''));
        if ($status !== '') {
            $query->where('room_status_projections.current_state', $status === 'pending' ? 'WAIT_CLEAN' : 'CLEANING');
        }

        $items = $query
            ->orderByDesc(DB::raw('COALESCE(cleaning_log.occurred_at, wait_clean_log.occurred_at, room_status_projections.last_changed_at)'))
            ->get()
            ->map(function (object $row): array {
                $currentState = (string) $row->current_state;
                $referenceTime = $row->cleaning_started_at ?? $row->wait_clean_at ?? $row->last_changed_at;
                $elapsedMinutes = $this->diffMinutes($referenceTime);
                $isOverdue = ($currentState === 'WAIT_CLEAN' && $elapsedMinutes > 45)
                    || ($currentState === 'CLEANING' && $elapsedMinutes > 90);

                return [
                    'room_id' => (int) $row->room_id,
                    'store_id' => (int) $row->store_id,
                    'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
                    'room_name' => (string) $row->room_name,
                    'order_no' => $row->order_no !== null ? (string) $row->order_no : null,
                    'current_state' => $currentState,
                    'task_status' => $currentState === 'CLEANING' ? 'in_progress' : 'pending',
                    'task_status_text' => $currentState === 'CLEANING' ? 'In Progress' : 'Pending',
                    'wait_clean_at' => $this->stringifyDateTime($row->wait_clean_at),
                    'cleaning_started_at' => $this->stringifyDateTime($row->cleaning_started_at),
                    'cleaning_finished_at' => $this->stringifyDateTime($row->cleaning_finished_at),
                    'assigned_cleaner_user_id' => $row->assigned_cleaner_user_id !== null ? (int) $row->assigned_cleaner_user_id : null,
                    'assigned_cleaner_name' => $row->assigned_cleaner_name !== null ? (string) $row->assigned_cleaner_name : null,
                    'assigned_cleaner_mobile' => $row->assigned_cleaner_mobile !== null ? (string) $row->assigned_cleaner_mobile : null,
                    'elapsed_minutes' => $elapsedMinutes,
                    'is_overdue' => $isOverdue,
                    'latest_recovery_at' => $this->stringifyDateTime($referenceTime),
                ];
            })
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => ['total' => count($items)],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function recoveryFlows(array $filters = []): array
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('rooms')) {
            return ['items' => [], 'meta' => ['total' => 0]];
        }

        $roomFinished = $this->latestRoomLogSubQuery('WAIT_CLEAN', ['room_use_finished']);
        $roomCleaningStarted = $this->latestRoomLogSubQuery('CLEANING', ['room_clean_started']);
        $roomCleaningFinished = $this->latestRoomLogSubQuery('IDLE', ['room_clean_finished']);
        $latestOrderState = $this->latestOrderStateSubQuery();

        $query = DB::table('orders')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'orders.room_id')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'orders.room_id')
            ->leftJoinSub($latestOrderState, 'latest_order_state', function ($join): void {
                $join->on('latest_order_state.order_no', '=', 'orders.order_no');
            })
            ->leftJoinSub($roomFinished, 'room_finished_log', function ($join): void {
                $join->on('room_finished_log.room_id', '=', 'orders.room_id');
            })
            ->leftJoinSub($roomCleaningStarted, 'room_cleaning_started_log', function ($join): void {
                $join->on('room_cleaning_started_log.room_id', '=', 'orders.room_id');
            })
            ->leftJoinSub($roomCleaningFinished, 'room_cleaning_finished_log', function ($join): void {
                $join->on('room_cleaning_finished_log.room_id', '=', 'orders.room_id');
            })
            ->select([
                'orders.order_no',
                'orders.id as order_id',
                'orders.status as order_status',
                'orders.completed_at',
                'orders.updated_at as order_updated_at',
                'orders.store_id',
                'stores.name as store_name',
                'orders.room_id',
                'rooms.name as room_name',
                'room_status_projections.current_state as room_current_state',
                'latest_order_state.occurred_at as order_finished_at',
                'room_finished_log.occurred_at as room_wait_clean_at',
                'room_cleaning_started_log.occurred_at as room_clean_started_at',
                'room_cleaning_finished_log.occurred_at as room_clean_finished_at',
            ])
            ->where(function ($builder): void {
                $builder->whereIn('orders.status', ['COMPLETED', 'FINISH_CONFIRMED', 'REFUNDED'])
                    ->orWhereIn('room_status_projections.current_state', ['WAIT_CLEAN', 'CLEANING']);
            });

        if (($filters['store_id'] ?? null) !== null && $filters['store_id'] !== '') {
            $query->where('orders.store_id', (int) $filters['store_id']);
        }

        if (($filters['order_no'] ?? null) !== null && trim((string) $filters['order_no']) !== '') {
            $query->where('orders.order_no', 'like', '%' . trim((string) $filters['order_no']) . '%');
        }

        $items = $query
            ->orderByDesc(DB::raw('COALESCE(orders.completed_at, latest_order_state.occurred_at, orders.updated_at)'))
            ->limit(100)
            ->get()
            ->map(function (object $row): array {
                $orderFinishedAt = $row->order_finished_at ?? $row->completed_at ?? $row->order_updated_at;
                $roomState = $row->room_current_state !== null ? (string) $row->room_current_state : 'UNKNOWN';
                $issues = [];

                if ($orderFinishedAt !== null && $row->room_wait_clean_at === null) {
                    $issues[] = 'order_finished_without_wait_clean';
                }

                if ($row->room_wait_clean_at !== null && $row->room_clean_started_at === null && $roomState !== 'IDLE') {
                    $issues[] = 'wait_clean_without_cleaning_start';
                }

                if ($row->room_clean_started_at !== null && $row->room_clean_finished_at === null && $roomState !== 'IDLE') {
                    $issues[] = 'cleaning_not_finished';
                }

                if ($roomState === 'IDLE' && $orderFinishedAt === null && $row->room_wait_clean_at === null) {
                    $issues[] = 'room_idle_without_order_finish_trace';
                }

                return [
                    'order_id' => (int) $row->order_id,
                    'order_no' => (string) $row->order_no,
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
                    'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                    'room_name' => $row->room_name !== null ? (string) $row->room_name : null,
                    'order_status' => (string) $row->order_status,
                    'room_current_state' => $roomState,
                    'steps' => [
                        'order_finished_at' => $this->stringifyDateTime($orderFinishedAt),
                        'wait_clean_at' => $this->stringifyDateTime($row->room_wait_clean_at),
                        'cleaning_started_at' => $this->stringifyDateTime($row->room_clean_started_at),
                        'cleaning_finished_at' => $this->stringifyDateTime($row->room_clean_finished_at),
                        'room_recovered_at' => $roomState === 'IDLE' ? $this->stringifyDateTime($row->room_clean_finished_at ?? $row->room_wait_clean_at) : null,
                    ],
                    'issues' => $issues,
                    'healthy' => $issues === [],
                ];
            })
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => ['total' => count($items)],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function issues(array $filters = []): array
    {
        if (! Schema::hasTable('merchant_issue_tickets')) {
            return ['items' => [], 'meta' => ['total' => 0]];
        }

        $query = DB::table('merchant_issue_tickets')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_issue_tickets.store_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'merchant_issue_tickets.room_id')
            ->leftJoin('merchant_users', 'merchant_users.id', '=', 'merchant_issue_tickets.assigned_cleaner_user_id')
            ->select([
                'merchant_issue_tickets.*',
                'stores.name as store_name',
                'rooms.name as room_name',
                'merchant_users.display_name as assigned_cleaner_name',
            ]);

        if (($filters['store_id'] ?? null) !== null && $filters['store_id'] !== '') {
            $query->where('merchant_issue_tickets.store_id', (int) $filters['store_id']);
        }

        if (($filters['status'] ?? null) !== null && trim((string) $filters['status']) !== '') {
            $query->where('merchant_issue_tickets.status', trim((string) $filters['status']));
        }

        if (($filters['anomaly_type'] ?? null) !== null && trim((string) $filters['anomaly_type']) !== '') {
            $query->where('merchant_issue_tickets.anomaly_type', trim((string) $filters['anomaly_type']));
        }

        $items = $query
            ->orderByDesc('merchant_issue_tickets.updated_at')
            ->get()
            ->map(fn (object $row): array => [
                'ticket_no' => (string) $row->ticket_no,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
                'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                'room_name' => $row->room_name !== null ? (string) $row->room_name : null,
                'merchant_user_id' => $row->merchant_user_id !== null ? (int) $row->merchant_user_id : null,
                'assigned_cleaner_user_id' => $row->assigned_cleaner_user_id !== null ? (int) $row->assigned_cleaner_user_id : null,
                'assigned_cleaner_name' => $row->assigned_cleaner_name !== null ? (string) $row->assigned_cleaner_name : null,
                'order_no' => $row->order_no !== null ? (string) $row->order_no : null,
                'anomaly_type' => (string) $row->anomaly_type,
                'severity' => (string) $row->severity,
                'title' => (string) $row->title,
                'description' => $row->description !== null ? (string) $row->description : null,
                'status' => (string) $row->status,
                'latest_follow_up' => $row->latest_follow_up !== null ? (string) $row->latest_follow_up : null,
                'resolution_summary' => $row->resolution_summary !== null ? (string) $row->resolution_summary : null,
                'resolved_at' => $this->stringifyDateTime($row->resolved_at),
                'created_at' => $this->stringifyDateTime($row->created_at),
                'updated_at' => $this->stringifyDateTime($row->updated_at),
                'meta' => $this->decodeJson($row->meta),
            ])
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => ['total' => count($items)],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $operator
     * @return array<string, mixed>
     */
    public function createIssue(array $payload, array $operator = []): array
    {
        $ticketNo = 'MIT-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
        $now = now();

        DB::table('merchant_issue_tickets')->insert([
            'ticket_no' => $ticketNo,
            'store_id' => $payload['store_id'] ?? null,
            'room_id' => $payload['room_id'] ?? null,
            'merchant_user_id' => $payload['merchant_user_id'] ?? null,
            'assigned_cleaner_user_id' => $payload['assigned_cleaner_user_id'] ?? null,
            'order_no' => $payload['order_no'] ?? null,
            'anomaly_type' => (string) $payload['anomaly_type'],
            'severity' => (string) ($payload['severity'] ?? 'medium'),
            'title' => (string) $payload['title'],
            'description' => $payload['description'] ?? null,
            'status' => (string) ($payload['status'] ?? 'open'),
            'source' => 'admin_collab',
            'latest_follow_up' => $payload['latest_follow_up'] ?? null,
            'operator_type' => 'admin',
            'operator_id' => $operator['id'] ?? null,
            'meta' => $this->encodeJson([
                'created_by' => $operator,
                'audit' => [
                    [
                        'action' => 'created',
                        'operator' => $operator,
                        'occurred_at' => $now->toDateTimeString(),
                    ],
                ],
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->findIssue($ticketNo);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $operator
     * @return array<string, mixed>
     */
    public function followUpIssue(string $ticketNo, array $payload, array $operator = []): array
    {
        $ticket = $this->findIssueRow($ticketNo);
        $meta = $this->decodeJson($ticket->meta ?? null);
        $audit = is_array($meta['audit'] ?? null) ? $meta['audit'] : [];
        $audit[] = [
            'action' => 'follow_up',
            'operator' => $operator,
            'follow_up' => (string) $payload['follow_up'],
            'occurred_at' => now()->toDateTimeString(),
        ];
        $meta['audit'] = $audit;

        DB::table('merchant_issue_tickets')
            ->where('ticket_no', $ticketNo)
            ->update([
                'status' => (string) ($payload['status'] ?? $ticket->status),
                'latest_follow_up' => (string) $payload['follow_up'],
                'meta' => $this->encodeJson($meta),
                'updated_at' => now(),
            ]);

        return $this->findIssue($ticketNo);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $operator
     * @return array<string, mixed>
     */
    public function resolveIssue(string $ticketNo, array $payload, array $operator = []): array
    {
        $ticket = $this->findIssueRow($ticketNo);
        $meta = $this->decodeJson($ticket->meta ?? null);
        $audit = is_array($meta['audit'] ?? null) ? $meta['audit'] : [];
        $audit[] = [
            'action' => 'resolved',
            'operator' => $operator,
            'resolution_summary' => (string) $payload['resolution_summary'],
            'occurred_at' => now()->toDateTimeString(),
        ];
        $meta['audit'] = $audit;

        DB::table('merchant_issue_tickets')
            ->where('ticket_no', $ticketNo)
            ->update([
                'status' => 'resolved',
                'resolution_summary' => (string) $payload['resolution_summary'],
                'latest_follow_up' => (string) ($payload['follow_up'] ?? $ticket->latest_follow_up),
                'operator_type' => 'admin',
                'operator_id' => $operator['id'] ?? null,
                'resolved_at' => now(),
                'meta' => $this->encodeJson($meta),
                'updated_at' => now(),
            ]);

        return $this->findIssue($ticketNo);
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function storeOperationSummary(array $filters): array
    {
        if (! Schema::hasTable('stores')) {
            return [];
        }

        $todayFrom = now()->startOfDay()->toDateTimeString();
        $todayTo = now()->endOfDay()->toDateTimeString();

        $ordersToday = DB::table('orders')
            ->selectRaw('store_id, COUNT(*) as order_count')
            ->whereBetween('created_at', [$todayFrom, $todayTo])
            ->groupBy('store_id');

        $roomStates = DB::table('room_status_projections')
            ->selectRaw(
                "store_id,
                SUM(CASE WHEN current_state = 'IN_USE' THEN 1 ELSE 0 END) as in_use_room_count,
                SUM(CASE WHEN current_state = 'WAIT_CLEAN' THEN 1 ELSE 0 END) as wait_clean_room_count,
                SUM(CASE WHEN current_state = 'CLEANING' THEN 1 ELSE 0 END) as cleaning_room_count"
            )
            ->groupBy('store_id');

        $issueStats = Schema::hasTable('merchant_issue_tickets')
            ? DB::table('merchant_issue_tickets')
                ->selectRaw(
                    "store_id,
                    SUM(CASE WHEN status IN ('open','pending','processing') THEN 1 ELSE 0 END) as open_issue_count,
                    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_issue_count"
                )
                ->groupBy('store_id')
            : null;

        $query = DB::table('stores')
            ->leftJoinSub($ordersToday, 'orders_today', function ($join): void {
                $join->on('orders_today.store_id', '=', 'stores.id');
            })
            ->leftJoinSub($roomStates, 'room_states', function ($join): void {
                $join->on('room_states.store_id', '=', 'stores.id');
            })
            ->select([
                'stores.id',
                'stores.name',
                'stores.open_status',
                DB::raw('COALESCE(orders_today.order_count, 0) as order_count'),
                DB::raw('COALESCE(room_states.in_use_room_count, 0) as in_use_room_count'),
                DB::raw('COALESCE(room_states.wait_clean_room_count, 0) as wait_clean_room_count'),
                DB::raw('COALESCE(room_states.cleaning_room_count, 0) as cleaning_room_count'),
            ]);

        if ($issueStats !== null) {
            $query->leftJoinSub($issueStats, 'issue_stats', function ($join): void {
                $join->on('issue_stats.store_id', '=', 'stores.id');
            });

            $query->addSelect([
                DB::raw('COALESCE(issue_stats.open_issue_count, 0) as open_issue_count'),
                DB::raw('COALESCE(issue_stats.resolved_issue_count, 0) as resolved_issue_count'),
            ]);
        } else {
            $query->addSelect([
                DB::raw('0 as open_issue_count'),
                DB::raw('0 as resolved_issue_count'),
            ]);
        }

        if (($filters['store_id'] ?? null) !== null && $filters['store_id'] !== '') {
            $query->where('stores.id', (int) $filters['store_id']);
        }

        return $query
            ->orderByDesc('open_issue_count')
            ->orderBy('stores.id')
            ->limit(20)
            ->get()
            ->map(fn (object $row): array => [
                'store_id' => (int) $row->id,
                'store_name' => (string) $row->name,
                'open_status' => (string) $row->open_status,
                'today_order_count' => (int) $row->order_count,
                'in_use_room_count' => (int) $row->in_use_room_count,
                'wait_clean_room_count' => (int) $row->wait_clean_room_count,
                'cleaning_room_count' => (int) $row->cleaning_room_count,
                'open_issue_count' => (int) $row->open_issue_count,
                'resolved_issue_count' => (int) $row->resolved_issue_count,
            ])
            ->values()
            ->all();
    }

    /**
     * @param Collection<int, array<string, mixed>> $recoveries
     * @param Collection<int, array<string, mixed>> $tasks
     * @param Collection<int, array<string, mixed>> $issues
     * @return list<array<string, mixed>>
     */
    private function anomalyHighlights(Collection $recoveries, Collection $tasks, Collection $issues): array
    {
        return [
            [
                'code' => 'room_recovery',
                'label' => 'Room recovery anomalies',
                'count' => $recoveries->where('healthy', false)->count(),
            ],
            [
                'code' => 'cleaning_overdue',
                'label' => 'Cleaning overdue',
                'count' => $tasks->where('is_overdue', true)->count(),
            ],
            [
                'code' => 'open_ticket',
                'label' => 'Open issue tickets',
                'count' => $issues->whereIn('status', ['open', 'pending', 'processing'])->count(),
            ],
        ];
    }

    private function latestRoomLogSubQuery(string $toStatus, array $actions = [])
    {
        $query = DB::table('room_state_logs')
            ->selectRaw('room_id, MAX(id) as latest_id')
            ->where('to_status', $toStatus);

        if ($actions !== []) {
            $query->whereIn('action', $actions);
        }

        return DB::table('room_state_logs as logs')
            ->joinSub($query->groupBy('room_id'), 'latest_room_logs', function ($join): void {
                $join->on('latest_room_logs.latest_id', '=', 'logs.id');
            })
            ->select([
                'logs.id',
                'logs.room_id',
                'logs.current_order_id',
                'logs.operator_id',
                'logs.occurred_at',
            ]);
    }

    private function latestOrderStateSubQuery()
    {
        $query = DB::table('order_state_logs')
            ->selectRaw('order_no, MAX(id) as latest_id')
            ->whereIn('to_state', ['COMPLETED', 'FINISH_CONFIRMED', 'REFUNDED'])
            ->groupBy('order_no');

        return DB::table('order_state_logs as logs')
            ->joinSub($query, 'latest_order_logs', function ($join): void {
                $join->on('latest_order_logs.latest_id', '=', 'logs.id');
            })
            ->select([
                'logs.order_no',
                'logs.to_state',
                'logs.occurred_at',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findIssue(string $ticketNo): array
    {
        return collect($this->issues(['ticket_no' => $ticketNo])['items'] ?? [])
            ->firstWhere('ticket_no', $ticketNo) ?? [];
    }

    private function findIssueRow(string $ticketNo): object
    {
        /** @var object|null $ticket */
        $ticket = DB::table('merchant_issue_tickets')->where('ticket_no', $ticketNo)->first();

        if ($ticket === null) {
            throw new \RuntimeException('issue ticket not found');
        }

        return $ticket;
    }

    private function diffMinutes(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        try {
            return Carbon::parse((string) $value)->diffInMinutes(now());
        } catch (\Throwable) {
            return 0;
        }
    }

    private function stringifyDateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function encodeJson(array $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
