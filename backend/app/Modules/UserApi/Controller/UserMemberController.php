<?php

declare(strict_types=1);

namespace App\Modules\UserApi\Controller;

use App\Http\Controllers\Controller;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserMemberController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        return ApiResponse::success($this->buildProfilePayload($request));
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $payload = array_filter([
            'nickname' => $this->nullableString($request->input('nickname')),
            'avatar_url' => $this->nullableString($request->input('avatar_url') ?: $request->input('avatar_path')),
            'updated_at' => now(),
        ], static fn ($value): bool => $value !== null);

        if ($payload !== []) {
            DB::table('users')->where('id', $userId)->update($payload);
        }

        return ApiResponse::success($this->buildProfilePayload($request), 'profile updated');
    }

    public function walletSummary(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $wallet = DB::table('wallet_accounts')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'wallet_accounts.franchisee_id')
            ->where('wallet_accounts.user_id', $userId)
            ->whereNull('wallet_accounts.deleted_at')
            ->orderBy('wallet_accounts.id')
            ->select([
                'wallet_accounts.id',
                'wallet_accounts.total_balance',
                'wallet_accounts.principal_balance',
                'wallet_accounts.gift_balance',
                'wallet_accounts.frozen_principal_balance',
                'wallet_accounts.frozen_gift_balance',
                'wallet_accounts.status',
                'franchisees.name as franchisee_name',
            ])
            ->first();

        if ($wallet === null) {
            return ApiResponse::success([
                'id' => null,
                'balance' => 0,
                'available_balance' => 0,
                'gift_balance' => 0,
                'total_balance' => 0,
                'frozen_balance' => 0,
                'store_id' => null,
                'store_name' => null,
            ]);
        }

        $frozenBalance = (float) $wallet->frozen_principal_balance + (float) $wallet->frozen_gift_balance;

        return ApiResponse::success([
            'id' => (int) $wallet->id,
            'balance' => (float) $wallet->total_balance,
            'available_balance' => (float) $wallet->principal_balance,
            'gift_balance' => (float) $wallet->gift_balance,
            'total_balance' => (float) $wallet->total_balance,
            'frozen_balance' => $frozenBalance,
            'store_id' => null,
            'store_name' => $wallet->franchisee_name ?: null,
            'status' => (string) $wallet->status,
        ]);
    }

    public function walletTransactions(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        [$page, $pageSize] = $this->resolvePagination($request);

        $query = DB::table('wallet_transactions')
            ->leftJoin('stores', 'stores.id', '=', 'wallet_transactions.store_id')
            ->leftJoin('store_profiles', function ($join): void {
                $join->on('store_profiles.store_id', '=', 'stores.id')
                    ->whereNull('store_profiles.deleted_at');
            })
            ->where('wallet_transactions.user_id', $userId);

        if ($this->nullableString($request->query('direction')) !== null) {
            $query->where('wallet_transactions.direction', strtolower((string) $request->query('direction')));
        }

        $total = (clone $query)->count();
        $items = $query
            ->orderByDesc('wallet_transactions.occurred_at')
            ->orderByDesc('wallet_transactions.id')
            ->forPage($page, $pageSize)
            ->get([
                'wallet_transactions.id',
                'wallet_transactions.transaction_no',
                'wallet_transactions.store_id',
                'wallet_transactions.direction',
                'wallet_transactions.transaction_type',
                'wallet_transactions.total_amount',
                'wallet_transactions.remark',
                'wallet_transactions.occurred_at',
                'wallet_transactions.created_at',
                'stores.name as store_name',
                'store_profiles.address_line as store_address',
            ])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'transaction_no' => (string) $row->transaction_no,
                'store_id' => $row->store_id ? (int) $row->store_id : null,
                'store_name' => $row->store_name ?: null,
                'store_address' => $row->store_address ?: null,
                'direction' => strtoupper((string) $row->direction),
                'transaction_type' => (string) $row->transaction_type,
                'amount' => (float) $row->total_amount,
                'remark' => (string) $row->remark,
                'created_at' => $this->formatDateTime($row->occurred_at ?: $row->created_at),
            ])
            ->values()
            ->all();

        return ApiResponse::success($this->paginatedPayload($items, $page, $pageSize, $total));
    }

    public function rechargePlans(Request $request): JsonResponse
    {
        $storeId = (int) $request->query('store_id', 0);
        $query = DB::table('recharge_reward_rules')->where('enabled', 1);

        if ($storeId > 0) {
            $query->where(function ($builder) use ($storeId): void {
                $builder->where('store_id', $storeId)->orWhereNull('store_id');
            });
        }

        $items = $query
            ->orderBy('threshold_amount')
            ->orderBy('id')
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'title' => (string) $row->rule_name,
                'money' => (float) $row->threshold_amount,
                'sale_money' => (float) $row->reward_amount,
                'integral' => 0,
                'store_id' => $row->store_id ? (int) $row->store_id : null,
            ])
            ->values()
            ->all();

        return ApiResponse::success([
            'items' => $items,
            'meta' => [
                'current_page' => 1,
                'page_size' => count($items),
                'total' => count($items),
                'total_pages' => 1,
            ],
        ]);
    }

    public function rechargeOrders(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        [$page, $pageSize] = $this->resolvePagination($request);

        $query = DB::table('recharge_orders')
            ->where('user_id', $userId)
            ->whereNull('deleted_at');

        $total = (clone $query)->count();
        $items = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->forPage($page, $pageSize)
            ->get([
                'id',
                'recharge_order_no',
                'payment_order_no',
                'payable_amount',
                'gift_amount',
                'status',
            ])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'recharge_order_no' => (string) $row->recharge_order_no,
                'payment_order_no' => $row->payment_order_no ?: null,
                'payable_amount' => (float) $row->payable_amount,
                'gift_amount' => (float) $row->gift_amount,
                'status' => (string) $row->status,
            ])
            ->values()
            ->all();

        return ApiResponse::success($this->paginatedPayload($items, $page, $pageSize, $total));
    }

    public function createRechargeOrder(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $wallet = DB::table('wallet_accounts')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();

        $plan = null;
        $planId = (int) $request->input('plan_id', $request->input('recharge_plan_id', 0));
        if ($planId > 0) {
            $plan = DB::table('recharge_reward_rules')->where('id', $planId)->first();
        }

        $payAmount = $plan ? (float) $plan->threshold_amount : 0.0;
        $giftAmount = $plan ? (float) $plan->reward_amount : 0.0;
        $franchiseeId = $wallet ? (int) $wallet->franchisee_id : 0;
        $storeId = (int) $request->input('store_id', 0);

        $now = now();
        $orderNo = 'RC' . $now->format('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $paymentOrderNo = 'PO' . $now->format('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $id = DB::table('recharge_orders')->insertGetId([
            'recharge_order_no' => $orderNo,
            'user_id' => $userId,
            'franchisee_id' => $franchiseeId,
            'store_id' => $storeId,
            'recharge_plan_id' => $planId > 0 ? $planId : null,
            'pay_amount' => $payAmount,
            'gift_amount' => $giftAmount,
            'credited_total_amount' => 0,
            'payable_amount' => $payAmount,
            'status' => 'wait_pay',
            'payment_order_no' => $paymentOrderNo,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ApiResponse::success([
            'id' => $id,
            'recharge_order_no' => $orderNo,
            'payment_order_no' => $paymentOrderNo,
            'payable_amount' => $payAmount,
            'gift_amount' => $giftAmount,
            'status' => 'wait_pay',
            'payment_intent' => [
                'channel' => 'wechat',
                'payment_order_no' => $paymentOrderNo,
                'pay_amount' => $payAmount,
            ],
        ], 'recharge order created', 201);
    }

    public function benefits(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        [$page, $pageSize] = $this->resolvePagination($request);

        $query = DB::table('member_benefits')
            ->leftJoin('stores', 'stores.id', '=', 'member_benefits.store_id')
            ->where('member_benefits.user_id', $userId);

        $benefitType = $this->nullableString($request->query('benefit_type'));
        if ($benefitType !== null) {
            $query->where('member_benefits.benefit_type', $benefitType);
        }

        $status = $this->nullableString($request->query('status'));
        if ($status !== null) {
            $query->where('member_benefits.status', strtolower($status));
        }

        $total = (clone $query)->count();
        $items = $query
            ->orderByDesc('member_benefits.updated_at')
            ->orderByDesc('member_benefits.id')
            ->forPage($page, $pageSize)
            ->get([
                'member_benefits.id',
                'member_benefits.benefit_no',
                'member_benefits.benefit_type',
                'member_benefits.name',
                'member_benefits.status',
                'member_benefits.remaining_quantity',
                'member_benefits.remaining_minutes',
                'member_benefits.remaining_amount',
                'member_benefits.valid_until',
                'member_benefits.rule_snapshot',
                'member_benefits.store_id',
                'stores.name as store_name',
            ])
            ->map(function ($row): array {
                $snapshot = $this->decodeJson($row->rule_snapshot);
                $price = (float) ($snapshot['price'] ?? $snapshot['base_price'] ?? $row->remaining_amount ?? 0);

                return [
                    'id' => (int) $row->id,
                    'benefit_no' => (string) $row->benefit_no,
                    'member_card_id' => (int) $row->id,
                    'benefit_type' => (string) $row->benefit_type,
                    'card_name' => (string) $row->name,
                    'name' => (string) $row->name,
                    'status' => strtoupper((string) $row->status),
                    'remaining_quantity' => (int) $row->remaining_quantity,
                    'remaining_minutes' => (int) $row->remaining_minutes,
                    'free_time' => (int) $row->remaining_minutes,
                    'remaining_amount' => (float) $row->remaining_amount,
                    'price' => $price,
                    'end_str' => $this->formatDateTime($row->valid_until),
                    'store_id' => $row->store_id ? (int) $row->store_id : null,
                    'store_name' => $row->store_name ?: null,
                    'rule_snapshot' => $snapshot,
                ];
            })
            ->values()
            ->all();

        return ApiResponse::success($this->paginatedPayload($items, $page, $pageSize, $total));
    }

    public function benefitOrders(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        [$page, $pageSize] = $this->resolvePagination($request);

        $query = DB::table('benefit_orders')->where('user_id', $userId);
        $total = (clone $query)->count();
        $items = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->forPage($page, $pageSize)
            ->get([
                'id',
                'benefit_order_no',
                'benefit_type',
                'status',
                'store_id',
                'created_at',
            ])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'benefit_order_no' => (string) $row->benefit_order_no,
                'title' => '权益订单 ' . $row->benefit_order_no,
                'benefit_type' => (string) $row->benefit_type,
                'status' => strtoupper((string) $row->status),
                'amount' => 0,
                'created_at' => $this->formatDateTime($row->created_at),
                'store_id' => $row->store_id ? (int) $row->store_id : null,
            ])
            ->values()
            ->all();

        return ApiResponse::success($this->paginatedPayload($items, $page, $pageSize, $total));
    }

    public function pointsAccount(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $account = DB::table('points_accounts')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();

        if ($account === null) {
            return ApiResponse::success([
                'id' => null,
                'available_points' => 0,
                'frozen_points' => 0,
                'total_earned_points' => 0,
                'total_spent_points' => 0,
                'sign_in_streak_days' => 0,
            ]);
        }

        return ApiResponse::success([
            'id' => (int) $account->id,
            'available_points' => (int) $account->available_points,
            'frozen_points' => (int) $account->frozen_points,
            'total_earned_points' => (int) $account->total_earned_points,
            'total_spent_points' => (int) $account->total_spent_points,
            'sign_in_streak_days' => 0,
        ]);
    }

    public function pointsTransactions(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        [$page, $pageSize] = $this->resolvePagination($request);

        $query = DB::table('points_transactions')->where('user_id', $userId);
        $total = (clone $query)->count();
        $items = $query
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->forPage($page, $pageSize)
            ->get([
                'id',
                'transaction_no',
                'direction',
                'transaction_type',
                'points',
                'remark',
                'occurred_at',
            ])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'transaction_no' => (string) $row->transaction_no,
                'direction' => strtoupper((string) $row->direction),
                'transaction_type' => (string) $row->transaction_type,
                'points' => (int) $row->points,
                'remark' => (string) $row->remark,
                'created_at' => $this->formatDateTime($row->occurred_at),
            ])
            ->values()
            ->all();

        return ApiResponse::success($this->paginatedPayload($items, $page, $pageSize, $total));
    }

    public function signIn(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $account = DB::table('points_accounts')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();

        if ($account === null) {
            return ApiResponse::success([
                'id' => null,
                'sign_date' => now()->toDateString(),
                'streak_days' => 0,
                'integral' => 0,
                'already_signed_in' => true,
            ]);
        }

        return ApiResponse::success([
            'id' => (int) $account->id,
            'sign_date' => now()->toDateString(),
            'streak_days' => 0,
            'integral' => 0,
            'already_signed_in' => true,
        ]);
    }

    public function messages(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        [$page, $pageSize] = $this->resolvePagination($request);
        $state = $this->messageState($userId);
        $messages = $this->buildMessages($userId, $state);
        $total = count($messages);
        $offset = max(0, ($page - 1) * $pageSize);
        $items = array_slice($messages, $offset, $pageSize);

        return ApiResponse::success($this->paginatedPayload($items, $page, $pageSize, $total));
    }

    public function markMessageRead(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $id = (string) $request->input('id', '');
        $state = $this->messageState($userId);

        if ($id !== '' && ! in_array($id, $state['read_ids'], true)) {
            $state['read_ids'][] = $id;
            $this->storeMessageState($userId, $state);
        }

        return ApiResponse::success([
            'id' => $id,
            'is_read' => true,
        ], 'message marked as read');
    }

    public function clearMessages(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $state = $this->messageState($userId);
        $state['cleared_at'] = now()->toDateTimeString();
        $state['read_ids'] = [];
        $this->storeMessageState($userId, $state);

        return ApiResponse::success([
            'cleared_at' => $state['cleared_at'],
        ], 'messages cleared');
    }

    public function unreadMessageSummary(Request $request): JsonResponse
    {
        $userId = $this->resolveUserId($request);
        $state = $this->messageState($userId);
        $messages = $this->buildMessages($userId, $state);
        $unreadCount = count(array_filter($messages, static fn (array $item): bool => ($item['is_read'] ?? 0) !== 1));

        return ApiResponse::success([
            'unread_count' => $unreadCount,
        ]);
    }

    private function buildProfilePayload(Request $request): array
    {
        $userId = $this->resolveUserId($request);
        $user = DB::table('users')
            ->leftJoin('member_profiles', 'member_profiles.user_id', '=', 'users.id')
            ->leftJoin('member_levels', 'member_levels.id', '=', 'member_profiles.member_level_id')
            ->leftJoin('wallet_accounts', function ($join): void {
                $join->on('wallet_accounts.user_id', '=', 'users.id')
                    ->whereNull('wallet_accounts.deleted_at');
            })
            ->leftJoin('points_accounts', function ($join): void {
                $join->on('points_accounts.user_id', '=', 'users.id')
                    ->whereNull('points_accounts.deleted_at');
            })
            ->where('users.id', $userId)
            ->select([
                'users.id',
                'users.mobile',
                'users.nickname',
                'users.name',
                'users.avatar_url',
                'users.profile_meta',
                'member_profiles.paid_amount_total',
                'member_profiles.order_count_total',
                'member_profiles.available_points',
                'member_profiles.member_level_id',
                'member_levels.name as level_name',
                'wallet_accounts.total_balance',
                'points_accounts.available_points as account_points',
            ])
            ->first();

        if ($user === null) {
            return [
                'id' => $userId,
                'nickname' => '本地调试用户',
                'mobile' => null,
                'avatar_url' => null,
                'coupon_num' => 0,
                'integral' => 0,
                'points' => 0,
                'balance' => 0,
                'total_money' => 0,
                'l' => [
                    'id' => 1,
                    'level_name' => '普通会员',
                    'levelName' => '普通会员',
                ],
                'requiresBindMobile' => false,
                'requires_bind_mobile' => false,
            ];
        }

        $couponCount = (int) DB::table('member_benefits')
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->count();

        $points = (int) ($user->account_points ?? $user->available_points ?? 0);
        $nickname = (string) ($user->nickname ?: $user->name ?: ('用户' . $userId));

        return [
            'id' => (int) $user->id,
            'user_id' => (int) $user->id,
            'nickname' => $nickname,
            'name' => $nickname,
            'mobile' => $user->mobile ?: null,
            'avatar_url' => $this->normalizeImageUrl((string) ($user->avatar_url ?? '')),
            'coupon_num' => $couponCount,
            'couponNum' => $couponCount,
            'integral' => $points,
            'points' => $points,
            'balance' => (float) ($user->total_balance ?? 0),
            'total_money' => (float) ($user->paid_amount_total ?? 0),
            'totalMoney' => (float) ($user->paid_amount_total ?? 0),
            'requiresBindMobile' => false,
            'requires_bind_mobile' => false,
            'l' => [
                'id' => (int) ($user->member_level_id ?? 1),
                'level_name' => (string) ($user->level_name ?: '普通会员'),
                'levelName' => (string) ($user->level_name ?: '普通会员'),
            ],
            'next_level' => null,
        ];
    }

    /**
     * @return array{read_ids: array<int, string>, cleared_at: ?string}
     */
    private function messageState(int $userId): array
    {
        $state = Cache::get($this->messageCacheKey($userId), []);

        return [
            'read_ids' => array_values(array_filter(
                is_array($state['read_ids'] ?? null) ? $state['read_ids'] : [],
                static fn ($value): bool => is_string($value) && $value !== '',
            )),
            'cleared_at' => is_string($state['cleared_at'] ?? null) && $state['cleared_at'] !== ''
                ? $state['cleared_at']
                : null,
        ];
    }

    /**
     * @param array{read_ids: array<int, string>, cleared_at: ?string} $state
     */
    private function storeMessageState(int $userId, array $state): void
    {
        Cache::put($this->messageCacheKey($userId), $state, now()->addDays(30));
    }

    /**
     * @param array{read_ids: array<int, string>, cleared_at: ?string} $state
     * @return array<int, array<string, mixed>>
     */
    private function buildMessages(int $userId, array $state): array
    {
        $orderMessages = DB::table('orders')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'orders.room_id')
            ->where('orders.member_id', $userId)
            ->orderByDesc('orders.created_at')
            ->limit(30)
            ->get([
                'orders.order_no',
                'orders.status',
                'orders.created_at',
                'stores.name as store_name',
                'rooms.name as room_name',
            ])
            ->map(function ($row) use ($state): array {
                $messageId = 'order-' . $row->order_no;
                $createdAt = $this->formatDateTime($row->created_at);

                return [
                    'id' => $messageId,
                    'title' => '订单状态更新',
                    'content' => sprintf(
                        '订单 %s 当前状态：%s。门店：%s，房间：%s。',
                        (string) $row->order_no,
                        strtoupper((string) $row->status),
                        (string) ($row->store_name ?: '待确认门店'),
                        (string) ($row->room_name ?: '待确认房间'),
                    ),
                    'is_read' => in_array($messageId, $state['read_ids'], true) ? 1 : 0,
                    'created_at' => $createdAt,
                    'create_time_str' => $createdAt,
                ];
            })
            ->values()
            ->all();

        $benefitMessages = DB::table('member_benefits')
            ->leftJoin('stores', 'stores.id', '=', 'member_benefits.store_id')
            ->where('member_benefits.user_id', $userId)
            ->orderByDesc('member_benefits.updated_at')
            ->limit(20)
            ->get([
                'member_benefits.id',
                'member_benefits.name',
                'member_benefits.status',
                'member_benefits.updated_at',
                'stores.name as store_name',
            ])
            ->map(function ($row) use ($state): array {
                $messageId = 'benefit-' . $row->id;
                $createdAt = $this->formatDateTime($row->updated_at);

                return [
                    'id' => $messageId,
                    'title' => '卡券权益更新',
                    'content' => sprintf(
                        '权益 %s 当前状态：%s。适用门店：%s。',
                        (string) $row->name,
                        strtoupper((string) $row->status),
                        (string) ($row->store_name ?: '平台通用'),
                    ),
                    'is_read' => in_array($messageId, $state['read_ids'], true) ? 1 : 0,
                    'created_at' => $createdAt,
                    'create_time_str' => $createdAt,
                ];
            })
            ->values()
            ->all();

        $messages = array_merge($orderMessages, $benefitMessages);
        $clearedAt = $state['cleared_at'] ? Carbon::parse($state['cleared_at']) : null;

        if ($clearedAt !== null) {
            $messages = array_values(array_filter($messages, function (array $item) use ($clearedAt): bool {
                $createdAt = $this->safeCarbon($item['created_at'] ?? null);
                return $createdAt === null || $createdAt->greaterThan($clearedAt);
            }));
        }

        usort($messages, static function (array $left, array $right): int {
            return strcmp((string) ($right['created_at'] ?? ''), (string) ($left['created_at'] ?? ''));
        });

        return $messages;
    }

    private function messageCacheKey(int $userId): string
    {
        return 'user-message-state:' . $userId;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolvePagination(Request $request): array
    {
        $page = max(1, (int) $request->query('page', 1));
        $pageSize = max(1, min(100, (int) $request->query('page_size', $request->query('limit', 20))));

        return [$page, $pageSize];
    }

    private function resolveUserId(Request $request): int
    {
        $candidate = (int) ($request->query('debug_user_id') ?: $request->header('X-Debug-User-Id') ?: 1);
        if ($candidate > 0 && DB::table('users')->where('id', $candidate)->exists()) {
            return $candidate;
        }

        $userId = (int) DB::table('users')->where('status', 'active')->orderBy('id')->value('id');

        return $userId > 0 ? $userId : 1;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    private function paginatedPayload(array $items, int $page, int $pageSize, int $total): array
    {
        return [
            'items' => $items,
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $pageSize > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        return $value === '' ? null : $value;
    }

    private function normalizeImageUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        $baseUrl = rtrim((string) config('app.url', ''), '/');
        $path = str_starts_with($url, '/') ? $url : '/' . $url;

        return $baseUrl !== '' ? $baseUrl . $path : $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : [];
        } catch (\JsonException) {
            return [];
        }
    }

    private function formatDateTime(mixed $value): ?string
    {
        $carbon = $this->safeCarbon($value);

        return $carbon?->format('Y-m-d H:i:s');
    }

    private function safeCarbon(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
