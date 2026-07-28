<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class OfficialAccountRecipientResolver
{
    /**
     * @return list<array<string, mixed>>
     */
    public function resolveUserRecipients(?int $memberId): array
    {
        if ($memberId === null || ! Schema::hasTable('users')) {
            return [];
        }

        $user = DB::table('users')
            ->where('id', $memberId)
            ->select(['id', 'nickname', 'openid', 'unionid'])
            ->first();

        if ($user === null) {
            return [];
        }

        $openid = trim((string) ($user->openid ?? ''));
        if ($openid === '' && Schema::hasTable('user_sessions')) {
            $openid = trim((string) (DB::table('user_sessions')
                ->where('user_id', $memberId)
                ->where('status', 'active')
                ->whereNotNull('wechat_openid')
                ->orderByDesc('id')
                ->value('wechat_openid') ?? ''));
        }

        if ($openid === '') {
            return [];
        }

        return [[
            'recipient_ref_id' => (int) $user->id,
            'member_id' => (int) $user->id,
            'merchant_user_id' => null,
            'openid' => $openid,
            'unionid' => trim((string) ($user->unionid ?? '')) ?: null,
            'display_name' => trim((string) ($user->nickname ?? '')) ?: ('member#' . (int) $user->id),
        ]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function resolveMerchantRecipients(?int $storeId): array
    {
        if ($storeId === null || ! Schema::hasTable('merchant_users')) {
            return [];
        }

        $recipients = collect();

        if (Schema::hasTable('merchant_sessions')) {
            $rows = DB::table('merchant_sessions')
                ->join('merchant_users', 'merchant_users.id', '=', 'merchant_sessions.merchant_user_id')
                ->where('merchant_sessions.current_store_id', $storeId)
                ->where('merchant_sessions.status', 'active')
                ->whereNotNull('merchant_sessions.wechat_openid')
                ->orderByDesc('merchant_sessions.id')
                ->get([
                    'merchant_sessions.merchant_user_id',
                    'merchant_sessions.wechat_openid',
                    'merchant_users.display_name',
                ]);

            $recipients = $recipients->merge($rows->map(fn (object $row): array => [
                'recipient_ref_id' => (int) $row->merchant_user_id,
                'member_id' => null,
                'merchant_user_id' => (int) $row->merchant_user_id,
                'openid' => trim((string) $row->wechat_openid),
                'unionid' => null,
                'display_name' => trim((string) ($row->display_name ?? '')) ?: ('merchant#' . (int) $row->merchant_user_id),
            ]));
        }

        if (Schema::hasTable('merchant_user_identities')) {
            $rows = DB::table('merchant_user_identities')
                ->join('merchant_users', 'merchant_users.id', '=', 'merchant_user_identities.merchant_user_id')
                ->where('merchant_user_identities.identity_type', 'openid')
                ->where('merchant_user_identities.identity_status', 'active')
                ->where(function ($query) use ($storeId): void {
                    $query->where('merchant_users.default_store_id', $storeId);

                    if (Schema::hasTable('merchant_user_store_scopes')) {
                        $query->orWhereExists(function ($scopeQuery) use ($storeId): void {
                            $scopeQuery->selectRaw('1')
                                ->from('merchant_user_store_scopes')
                                ->whereColumn('merchant_user_store_scopes.merchant_user_id', 'merchant_users.id')
                                ->where('merchant_user_store_scopes.store_id', $storeId)
                                ->where('merchant_user_store_scopes.status', 'active');
                        });
                    }
                })
                ->get([
                    'merchant_user_identities.merchant_user_id',
                    'merchant_user_identities.identifier',
                    'merchant_users.display_name',
                ]);

            $recipients = $recipients->merge($rows->map(fn (object $row): array => [
                'recipient_ref_id' => (int) $row->merchant_user_id,
                'member_id' => null,
                'merchant_user_id' => (int) $row->merchant_user_id,
                'openid' => trim((string) $row->identifier),
                'unionid' => null,
                'display_name' => trim((string) ($row->display_name ?? '')) ?: ('merchant#' . (int) $row->merchant_user_id),
            ]));
        }

        return $this->deduplicateRecipients($recipients);
    }

    /**
     * @param Collection<int, array<string, mixed>> $recipients
     * @return list<array<string, mixed>>
     */
    private function deduplicateRecipients(Collection $recipients): array
    {
        return $recipients
            ->filter(fn (array $recipient): bool => ($recipient['openid'] ?? '') !== '')
            ->unique(fn (array $recipient): string => (string) ($recipient['merchant_user_id'] ?? $recipient['member_id'] ?? '') . '|' . (string) $recipient['openid'])
            ->values()
            ->all();
    }
}
