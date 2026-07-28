<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class AdminWechatNotificationLogQueryService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function search(array $filters = []): array
    {
        if (! Schema::hasTable('wechat_notification_logs')) {
            return [
                'items' => [],
                'summary' => [
                    'total' => 0,
                    'sent_total' => 0,
                    'failed_total' => 0,
                    'skipped_total' => 0,
                    'pending_total' => 0,
                ],
                'meta' => [
                    'page' => 1,
                    'page_size' => 20,
                    'total' => 0,
                ],
            ];
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = min(100, max(1, (int) ($filters['page_size'] ?? 20)));

        $query = DB::table('wechat_notification_logs')
            ->leftJoin('stores', 'stores.id', '=', 'wechat_notification_logs.store_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'wechat_notification_logs.room_id')
            ->leftJoin('users', 'users.id', '=', 'wechat_notification_logs.member_id')
            ->leftJoin('merchant_users', 'merchant_users.id', '=', 'wechat_notification_logs.merchant_user_id')
            ->select([
                'wechat_notification_logs.*',
                'stores.name as store_name',
                'rooms.name as room_name',
                'users.nickname as member_nickname',
                'users.mobile as member_mobile',
                'merchant_users.display_name as merchant_user_name',
            ]);

        $this->applyFilters($query, $filters);

        $total = (clone $query)->count('wechat_notification_logs.id');
        $items = (clone $query)
            ->orderByDesc('wechat_notification_logs.id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(fn (object $row): array => $this->mapRow($row))
            ->all();

        $summaryQuery = DB::table('wechat_notification_logs');
        $this->applyFilters($summaryQuery, $filters, false);

        return [
            'items' => $items,
            'summary' => [
                'total' => (int) $total,
                'sent_total' => (int) (clone $summaryQuery)->where('status', 'sent')->count(),
                'failed_total' => (int) (clone $summaryQuery)->where('status', 'failed')->count(),
                'skipped_total' => (int) (clone $summaryQuery)->where('status', 'skipped')->count(),
                'pending_total' => (int) (clone $summaryQuery)->where('status', 'pending')->count(),
            ],
            'meta' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => (int) $total,
            ],
        ];
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters, bool $withJoins = true): void
    {
        if (($sceneCode = trim((string) ($filters['scene_code'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.scene_code', $sceneCode);
        }

        if (($status = trim((string) ($filters['status'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.status', $status);
        }

        if (($recipientType = trim((string) ($filters['recipient_type'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.recipient_type', $recipientType);
        }

        if (($orderNo = trim((string) ($filters['order_no'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.order_no', 'like', '%' . $orderNo . '%');
        }

        if (($reservationNo = trim((string) ($filters['reservation_no'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.reservation_no', 'like', '%' . $reservationNo . '%');
        }

        if (($skipReason = trim((string) ($filters['skip_reason'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.skip_reason', 'like', '%' . $skipReason . '%');
        }

        if (($storeId = trim((string) ($filters['store_id'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.store_id', (int) $storeId);
        }

        if (($mobile = trim((string) ($filters['member_mobile'] ?? ''))) !== '' && $withJoins) {
            $query->where('users.mobile', 'like', '%' . $mobile . '%');
        }

        if (($dateFrom = trim((string) ($filters['date_from'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.created_at', '>=', $dateFrom . ' 00:00:00');
        }

        if (($dateTo = trim((string) ($filters['date_to'] ?? ''))) !== '') {
            $query->where('wechat_notification_logs.created_at', '<=', $dateTo . ' 23:59:59');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRow(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'scene_code' => (string) $row->scene_code,
            'recipient_type' => (string) $row->recipient_type,
            'recipient_ref_id' => $row->recipient_ref_id !== null ? (int) $row->recipient_ref_id : null,
            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
            'merchant_user_id' => $row->merchant_user_id !== null ? (int) $row->merchant_user_id : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'store_name' => $row->store_name ? (string) $row->store_name : null,
            'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
            'room_name' => $row->room_name ? (string) $row->room_name : null,
            'recipient_openid' => $row->recipient_openid ? (string) $row->recipient_openid : null,
            'recipient_unionid' => $row->recipient_unionid ? (string) $row->recipient_unionid : null,
            'order_no' => $row->order_no ? (string) $row->order_no : null,
            'reservation_no' => $row->reservation_no ? (string) $row->reservation_no : null,
            'business_key' => $row->business_key ? (string) $row->business_key : null,
            'template_id' => $row->template_id ? (string) $row->template_id : null,
            'idempotency_key' => (string) $row->idempotency_key,
            'status' => (string) $row->status,
            'skip_reason' => $row->skip_reason ? (string) $row->skip_reason : null,
            'request_payload' => $this->decodeJson($row->request_payload),
            'response_payload' => $this->decodeJson($row->response_payload),
            'sent_at' => $row->sent_at ? (string) $row->sent_at : null,
            'created_at' => $row->created_at ? (string) $row->created_at : null,
            'updated_at' => $row->updated_at ? (string) $row->updated_at : null,
            'member_nickname' => $row->member_nickname ? (string) $row->member_nickname : null,
            'member_mobile' => $row->member_mobile ? (string) $row->member_mobile : null,
            'merchant_user_name' => $row->merchant_user_name ? (string) $row->merchant_user_name : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(mixed $value): ?array
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : null;
        } catch (\JsonException) {
            return null;
        }
    }
}
