<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Application\Mappers;

use App\Modules\MerchantAccount\Domain\DTO\MerchantAccountOption;
use App\Modules\MerchantAccount\Domain\Entities\MerchantIdentity;
use App\Modules\MerchantAccount\Domain\Entities\MerchantLoginLog;
use App\Modules\MerchantAccount\Domain\Entities\MerchantLoginSession;
use App\Modules\MerchantAccount\Domain\Entities\MerchantUser;
use App\Modules\MerchantAccount\Domain\Enums\MerchantIdentityStatus;
use App\Modules\MerchantAccount\Domain\Enums\MerchantIdentityType;
use App\Modules\MerchantAccount\Domain\Enums\MerchantMembershipPositionCode;
use App\Modules\MerchantAccount\Domain\Enums\MerchantSessionStatus;
use App\Modules\MerchantAccount\Domain\Enums\MerchantUserStatus;
use DateTimeImmutable;

class LegacyStaffMapper
{
    /**
     * @param array<string, mixed> $legacyStaffRow
     */
    public function mapUser(array $legacyStaffRow): MerchantUser
    {
        return new MerchantUser(
            id: null,
            displayName: $this->readString($legacyStaffRow, ['realname', 'nickname', 'account']) ?? 'Legacy Staff',
            status: $this->readBool($legacyStaffRow['status'] ?? 0)
                ? MerchantUserStatus::ACTIVE
                : MerchantUserStatus::DISABLED,
            legacyStaffId: $this->readInt($legacyStaffRow, 'id'),
            defaultFranchiseeId: $this->readInt($legacyStaffRow, 'com_id'),
            defaultStoreId: $this->readInt($legacyStaffRow, 'wx_last_store_id'),
            accountTypeHint: $this->readString($legacyStaffRow, ['account_type']),
            mobile: $this->readString($legacyStaffRow, ['mobile', 'phone']),
            lastLoginAt: $this->readDateTime($legacyStaffRow, 'wx_last_login_time'),
            passwordUpgradedAt: null,
        );
    }

    /**
     * @param array<string, mixed> $legacyStaffRow
     * @return list<MerchantIdentity>
     */
    public function mapIdentities(array $legacyStaffRow): array
    {
        $identities = [];
        $merchantUserId = $this->readInt($legacyStaffRow, 'id');
        $legacySessionKey = $this->readString($legacyStaffRow, ['session_key']);
        $legacyAccountType = $this->readString($legacyStaffRow, ['account_type']);

        $account = $this->readString($legacyStaffRow, ['account']);
        if ($account !== null) {
            $identities[] = new MerchantIdentity(
                id: null,
                merchantUserId: $merchantUserId,
                type: MerchantIdentityType::ACCOUNT,
                identifier: $account,
                credentialHash: $this->readString($legacyStaffRow, ['password']),
                isPrimary: true,
                status: MerchantIdentityStatus::ACTIVE,
                boundAt: null,
                unboundAt: null,
                metadata: [
                    'legacy_account_type' => $legacyAccountType,
                    'legacy_session_key' => $legacySessionKey,
                ],
            );
        }

        $mobile = $this->readString($legacyStaffRow, ['mobile', 'phone']);
        if ($mobile !== null) {
            $identities[] = new MerchantIdentity(
                id: null,
                merchantUserId: $merchantUserId,
                type: MerchantIdentityType::MOBILE,
                identifier: $mobile,
                credentialHash: null,
                isPrimary: false,
                status: MerchantIdentityStatus::ACTIVE,
                boundAt: null,
                unboundAt: null,
                metadata: [
                    'legacy_account_type' => $legacyAccountType,
                ],
            );
        }

        $openid = $this->readString($legacyStaffRow, ['openid']);
        if ($openid !== null) {
            $identities[] = new MerchantIdentity(
                id: null,
                merchantUserId: $merchantUserId,
                type: MerchantIdentityType::OPENID,
                identifier: $openid,
                credentialHash: null,
                isPrimary: false,
                status: MerchantIdentityStatus::ACTIVE,
                boundAt: $this->readDateTime($legacyStaffRow, 'wx_last_login_time'),
                unboundAt: null,
                metadata: [
                    'legacy_session_key' => $legacySessionKey,
                    'supports_unbind' => true,
                ],
            );
        }

        $unionid = $this->readString($legacyStaffRow, ['unionid']);
        if ($unionid !== null) {
            $identities[] = new MerchantIdentity(
                id: null,
                merchantUserId: $merchantUserId,
                type: MerchantIdentityType::UNIONID,
                identifier: $unionid,
                credentialHash: null,
                isPrimary: false,
                status: MerchantIdentityStatus::ACTIVE,
                boundAt: $this->readDateTime($legacyStaffRow, 'wx_last_login_time'),
                unboundAt: null,
                metadata: [
                    'supports_unbind' => true,
                ],
            );
        }

        return $identities;
    }

    /**
     * @param list<array<string, mixed>> $legacyStaffRows
     * @return list<MerchantAccountOption>
     */
    public function mapAccountOptions(array $legacyStaffRows): array
    {
        $options = [];

        foreach ($legacyStaffRows as $legacyStaffRow) {
            $legacyStaffId = $this->readInt($legacyStaffRow, 'id');
            $franchiseeId = $this->readInt($legacyStaffRow, 'com_id');
            $positionCode = $this->mapPositionCode($legacyStaffRow['account_type'] ?? null);

            $options[] = new MerchantAccountOption(
                membershipIdentifier: sprintf(
                    'legacy-%s-franchisee-%s',
                    $legacyStaffId ?? 'draft',
                    $franchiseeId ?? 'shared'
                ),
                franchiseeId: $franchiseeId,
                franchiseeName: $this->readString($legacyStaffRow, ['com_name', 'franchisee_name']) ?? 'Legacy Franchisee',
                positionCode: $positionCode,
                defaultStoreId: $this->readInt($legacyStaffRow, 'wx_last_store_id'),
                legacyStaffId: $legacyStaffId,
                storeCount: 1,
                requiresPasswordUpgrade: true,
            );
        }

        return $options;
    }

    /**
     * @param array<string, mixed> $legacyStaffRow
     */
    public function mapLoginSessionDraft(array $legacyStaffRow): MerchantLoginSession
    {
        $legacyStaffId = $this->readInt($legacyStaffRow, 'id');
        $franchiseeId = $this->readInt($legacyStaffRow, 'com_id');

        return new MerchantLoginSession(
            id: null,
            merchantUserId: $legacyStaffId,
            sessionId: sprintf('legacy-session-%s', $legacyStaffId ?? 'draft'),
            currentFranchiseeId: $franchiseeId,
            currentStoreId: $this->readInt($legacyStaffRow, 'wx_last_store_id'),
            membershipIdentifier: sprintf(
                'legacy-%s-franchisee-%s',
                $legacyStaffId ?? 'draft',
                $franchiseeId ?? 'shared'
            ),
            dataScopeVersion: 1,
            wechatOpenid: $this->readString($legacyStaffRow, ['openid']),
            sessionKey: $this->readString($legacyStaffRow, ['session_key']),
            status: MerchantSessionStatus::ACTIVE,
            lastUsedAt: $this->readDateTime($legacyStaffRow, 'wx_last_login_time'),
            expiresAt: null,
            revokedAt: null,
        );
    }

    /**
     * @param array<string, mixed> $legacyStaffRow
     */
    public function mapLoginLogDraft(
        array $legacyStaffRow,
        bool $successful = true,
        ?string $failureReason = null
    ): MerchantLoginLog {
        return new MerchantLoginLog(
            id: null,
            merchantUserId: $this->readInt($legacyStaffRow, 'id'),
            legacyStaffId: $this->readInt($legacyStaffRow, 'id'),
            accountInput: $this->readString($legacyStaffRow, ['account']) ?? 'legacy_demo',
            loginChannel: 'account_password',
            selectedFranchiseeId: $this->readInt($legacyStaffRow, 'com_id'),
            selectedStoreId: $this->readInt($legacyStaffRow, 'wx_last_store_id'),
            wechatOpenid: $this->readString($legacyStaffRow, ['openid']),
            successful: $successful,
            failureReason: $failureReason,
            requestIp: null,
            userAgent: null,
            occurredAt: $this->readDateTime($legacyStaffRow, 'wx_last_login_time') ?? new DateTimeImmutable(),
        );
    }

    private function mapPositionCode(mixed $legacyAccountType): MerchantMembershipPositionCode
    {
        $normalized = is_string($legacyAccountType)
            ? strtolower(trim($legacyAccountType))
            : (is_int($legacyAccountType) ? (string) $legacyAccountType : '');

        return match ($normalized) {
            'manager', 'store_manager', 'shop_manager', '1' => MerchantMembershipPositionCode::STORE_MANAGER,
            'cleaner', 'cleaning', 'housekeeping', '3' => MerchantMembershipPositionCode::CLEANER,
            'agent', 'agent_admin', 'agent_manager', '4', '5' => MerchantMembershipPositionCode::AGENT_ADMIN,
            default => MerchantMembershipPositionCode::STAFF,
        };
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string> $keys
     */
    private function readString(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function readInt(array $row, string $key): ?int
    {
        $value = $row[$key] ?? null;

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    private function readBool(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true'], true);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function readDateTime(array $row, string $key): ?DateTimeImmutable
    {
        $value = $row[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
