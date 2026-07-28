<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Application\Services;

use App\Modules\MerchantAccount\Application\Mappers\LegacyStaffMapper;
use App\Modules\MerchantAccount\Domain\Contracts\WechatSessionGatewayInterface;
use App\Modules\MerchantAccount\Domain\DTO\MerchantAccountOption;
use App\Modules\MerchantAccount\Domain\DTO\MerchantLoginRequest;
use App\Modules\MerchantAccount\Domain\DTO\MerchantLoginResult;
use App\Modules\MerchantAccount\Domain\Enums\MerchantMembershipPositionCode;
use App\Modules\StoreCenter\Application\Services\StoreApplicationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MerchantAuthService
{
    public function __construct(
        private readonly PasswordUpgradeService $passwordUpgradeService,
        private readonly LegacyStaffMapper $legacyStaffMapper,
        private readonly StoreApplicationService $storeApplicationService,
        private readonly ?WechatSessionGatewayInterface $wechatSessionGateway = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function accountOptions(string $account): array
    {
        $legacyRows = $this->buildSampleLegacyRows($account);
        $options = $this->legacyStaffMapper->mapAccountOptions($legacyRows);

        return [
            'module' => 'MerchantAccount',
            'status' => 'placeholder',
            'account' => $account,
            'supports_legacy_account_password' => true,
            'supports_multi_franchisee_selection' => true,
            'account_options' => $this->serializeAccountOptions($options),
            'message' => 'Merchant account options skeleton is ready.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function login(array $payload): array
    {
        $request = MerchantLoginRequest::fromArray($payload);
        $localDemoContext = $this->resolveLocalDemoContext($request);
        if ($localDemoContext !== null) {
            return $localDemoContext;
        }

        $seededContext = $this->resolveSeededAccountContext($request);
        if ($seededContext !== null) {
            return $seededContext;
        }

        $legacyRows = $this->buildSampleLegacyRows($request->account);
        $options = $this->legacyStaffMapper->mapAccountOptions($legacyRows);
        $selectedOption = $this->selectAccountOption(
            $options,
            $request->membershipIdentifier,
            $request->franchiseeId
        );
        $passwordPlan = $this->passwordUpgradeService->planUpgrade(
            '5f4dcc3b5aa765d61d8327deb882cf99'
        );
        $wechatSession = $this->resolveWechatSession($request->wechatCode);
        $currentStoreId = $request->storeId ?? $selectedOption?->defaultStoreId ?? 17;

        try {
            $currentStore = $this->storeApplicationService->merchantShow((int) $currentStoreId);
        } catch (\Throwable) {
            $currentStoreId = 17;
            $currentStore = $this->storeApplicationService->merchantShow(17);
        }

        $result = new MerchantLoginResult(
            accessToken: sprintf('merchant-token-%s', $request->account !== '' ? $request->account : 'draft'),
            sessionId: sprintf('merchant-session-%s', $selectedOption?->membershipIdentifier ?? 'pending'),
            merchantUserId: $selectedOption?->legacyStaffId,
            membershipIdentifier: $selectedOption?->membershipIdentifier,
            franchiseeId: $selectedOption?->franchiseeId,
            currentStoreId: $currentStoreId,
            dataScopeVersion: 1,
            requiresWechatBind: $wechatSession === null,
            requiresPasswordUpgrade: $passwordPlan['required'],
            positionCode: $selectedOption?->positionCode->value,
            accountOptions: $options,
            legacy: [
                'account' => $request->account,
                'franchiseeData' => $selectedOption?->toLegacySummary(),
                'wx_login_reserved' => true,
            ],
        );

        return [
            'module' => 'MerchantAccount',
            'status' => 'success',
            'request' => $request->toArray(),
            'supports_legacy_account_password' => true,
            'supports_multi_franchisee_selection' => true,
            'password_upgrade' => $passwordPlan,
            'wechat_session' => $wechatSession,
            'login_result' => $result->toArray(),
            'token' => $result->accessToken,
            'session_id' => $result->sessionId,
            'currentStoreId' => $currentStoreId,
            'current_store_id' => $currentStoreId,
            'currentStore' => $currentStore,
            'current_store' => $currentStore,
            'session' => [
                'accessToken' => $result->accessToken,
                'access_token' => $result->accessToken,
                'token' => $result->accessToken,
                'sessionId' => $result->sessionId,
                'session_id' => $result->sessionId,
                'storeAuthcode' => null,
                'store_authcode' => null,
            ],
            'account' => [
                'id' => $selectedOption?->legacyStaffId ?? 1001,
                'account' => $request->account !== '' ? $request->account : 'legacy_demo',
                'display_name' => $selectedOption?->franchiseeName ?? 'Legacy Manager',
                'mobile' => '13800000001',
                'roles' => [$selectedOption?->positionCode->value ?? 'store_manager'],
            ],
            'membership' => [
                'membership_id' => $selectedOption?->membershipIdentifier ?? 'membership-demo',
                'franchisee_id' => $selectedOption?->franchiseeId ?? 2001,
                'franchisee_name' => $selectedOption?->franchiseeName ?? 'North Franchise',
                'position_code' => $selectedOption?->positionCode->value ?? 'store_manager',
                'default_store_id' => $currentStoreId,
                'visibleStores' => [$currentStore],
            ],
            'memberships' => [
                [
                    'membership_id' => $selectedOption?->membershipIdentifier ?? 'membership-demo',
                    'franchisee_id' => $selectedOption?->franchiseeId ?? 2001,
                    'franchisee_name' => $selectedOption?->franchiseeName ?? 'North Franchise',
                    'position_code' => $selectedOption?->positionCode->value ?? 'store_manager',
                    'default_store_id' => $currentStoreId,
                    'visibleStores' => [$currentStore],
                ],
            ],
            'permissionSummary' => [
                'auth' => 1,
                'authList' => ['21', '24', '31'],
                'permissionCodes' => [
                    'merchant.menu.store.config',
                    'merchant.menu.cleaning.manage',
                    'merchant.menu.room.manage',
                    'store.view',
                    'store.update',
                    'cleaning.task.view',
                    'room.view',
                ],
            ],
            'legacy' => [
                'franchiseeData' => [
                    'auth' => 1,
                    'authList' => ['21', '24', '31'],
                    'storeId' => $currentStoreId,
                    'storeName' => $currentStore['store_name'] ?? '兰州兰资环店',
                    'accountType' => $selectedOption?->positionCode->value ?? 'store_manager',
                    'nickname' => 'Legacy Manager',
                    'phone' => '13800000001',
                ],
            ],
            'message' => 'Merchant login skeleton is ready.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function restoreContext(array $payload = []): array
    {
        $requestedStoreId = isset($payload['store_id']) && is_numeric((string) $payload['store_id'])
            ? (int) $payload['store_id']
            : (isset($payload['current_store_id']) && is_numeric((string) $payload['current_store_id'])
                ? (int) $payload['current_store_id']
                : null);
        $token = isset($payload['token']) ? trim((string) $payload['token']) : '';
        $sessionId = isset($payload['session_id']) ? trim((string) $payload['session_id']) : '';
        $account = $this->extractAccountFromToken($token);

        if ($account !== null) {
            $localProfile = $this->resolveLocalDemoProfile($account);
            if ($localProfile !== null) {
                return $this->buildLocalDemoContext($account, $localProfile, $requestedStoreId);
            }

            $seededContext = $this->resolveSeededAccountContextByAccount($account, $requestedStoreId, $sessionId, $token);
            if ($seededContext !== null) {
                return $seededContext;
            }
        }

        $positionCode = trim((string) ($payload['position_code'] ?? 'store_manager'));
        if ($positionCode === '') {
            $positionCode = 'store_manager';
        }

        $fallbackStoreId = $requestedStoreId ?? 4;

        try {
            $currentStore = $this->storeApplicationService->merchantShow($fallbackStoreId);
        } catch (\Throwable) {
            $fallbackStoreId = 4;
            $currentStore = $this->storeApplicationService->merchantShow($fallbackStoreId);
        }

        $permissionCodes = $this->permissionCodesForPosition($positionCode);
        $authList = $this->legacyAuthListForPosition($positionCode);

        return [
            'module' => 'MerchantAccount',
            'status' => 'success',
            'token' => $token,
            'session_id' => $sessionId,
            'currentStoreId' => $fallbackStoreId,
            'current_store_id' => $fallbackStoreId,
            'currentStore' => $currentStore,
            'current_store' => $currentStore,
            'session' => [
                'accessToken' => $token,
                'access_token' => $token,
                'token' => $token,
                'sessionId' => $sessionId,
                'session_id' => $sessionId,
                'storeAuthcode' => null,
                'store_authcode' => null,
            ],
            'account' => [
                'id' => 1001,
                'account' => $account ?? 'merchant_demo',
                'display_name' => $this->displayNameForPosition($positionCode),
                'nickname' => $this->displayNameForPosition($positionCode),
                'mobile' => $this->mobileForPosition($positionCode),
                'roles' => [$positionCode],
                'account_type' => $positionCode,
            ],
            'membership' => [
                'membership_id' => sprintf('fallback-%s-store-%d', $positionCode, $fallbackStoreId),
                'franchisee_id' => (int) ($currentStore['franchisee_id'] ?? 0),
                'franchisee_name' => (string) ($currentStore['franchisee_name'] ?? '默认加盟商'),
                'position_code' => $positionCode,
                'default_store_id' => $fallbackStoreId,
                'visibleStores' => [$currentStore],
            ],
            'memberships' => [[
                'membership_id' => sprintf('fallback-%s-store-%d', $positionCode, $fallbackStoreId),
                'franchisee_id' => (int) ($currentStore['franchisee_id'] ?? 0),
                'franchisee_name' => (string) ($currentStore['franchisee_name'] ?? '默认加盟商'),
                'position_code' => $positionCode,
                'default_store_id' => $fallbackStoreId,
                'visibleStores' => [$currentStore],
            ]],
            'permissionSummary' => [
                'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                'authList' => $authList,
                'permissionCodes' => $permissionCodes,
            ],
            'legacy' => [
                'franchiseeData' => [
                    'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                    'authList' => $authList,
                    'storeId' => $fallbackStoreId,
                    'storeName' => (string) ($currentStore['store_name'] ?? $currentStore['name'] ?? ''),
                    'accountType' => $positionCode,
                    'nickname' => $this->displayNameForPosition($positionCode),
                    'phone' => $this->mobileForPosition($positionCode),
                ],
            ],
            'message' => 'Merchant context fallback restored.',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveSeededAccountContext(MerchantLoginRequest $request): ?array
    {
        $account = trim($request->account);
        if ($account === '') {
            return null;
        }

        $identity = DB::table('merchant_user_identities')
            ->where('identity_type', 'account')
            ->where('identifier', $account)
            ->where('identity_status', 'active')
            ->first();

        if ($identity === null) {
            return null;
        }

        if (! password_verify($request->password, (string) ($identity->credential_hash ?? ''))) {
            throw new \InvalidArgumentException('账号或密码错误');
        }

        $resolved = $this->resolveSeededAccountContextByAccount(
            account: $account,
            requestedStoreId: $request->storeId,
        );

        if ($resolved !== null) {
            return $resolved;
        }

        $merchantUser = DB::table('merchant_users')
            ->where('id', $identity->merchant_user_id)
            ->whereNull('deleted_at')
            ->first();

        if ($merchantUser === null || (string) $merchantUser->status !== 'active') {
            throw new \InvalidArgumentException('账号已停用');
        }

        $roleRow = DB::table('merchant_user_roles')
            ->join('merchant_roles', 'merchant_user_roles.role_id', '=', 'merchant_roles.id')
            ->where('merchant_user_roles.merchant_user_id', $merchantUser->id)
            ->where('merchant_user_roles.status', 'active')
            ->orderByRaw('merchant_user_roles.store_id IS NULL')
            ->select([
                'merchant_user_roles.membership_identifier',
                'merchant_user_roles.franchisee_id',
                'merchant_user_roles.store_id',
                'merchant_roles.role_code',
                'merchant_roles.role_name',
            ])
            ->first();

        $positionCode = (string) ($roleRow->role_code ?? $merchantUser->account_type_hint ?? 'staff');
        $currentStoreId = (int) ($request->storeId ?: ($roleRow->store_id ?? $merchantUser->default_store_id ?? 17));

        try {
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        } catch (\Throwable) {
            $currentStoreId = 17;
            $currentStore = $this->storeApplicationService->merchantShow(17);
        }

        $franchiseeId = (int) ($roleRow->franchisee_id ?? $merchantUser->default_franchisee_id ?? ($currentStore['franchisee_id'] ?? 0));
        $membershipIdentifier = (string) ($roleRow->membership_identifier ?? sprintf('seeded-%s-store-%s', $merchantUser->id, $currentStoreId));
        $permissionCodes = $this->permissionCodesForPosition($positionCode);
        $authList = $this->legacyAuthListForPosition($positionCode);
        $accessToken = sprintf('merchant-token-%s', $account);
        $sessionId = sprintf('merchant-session-%s', $membershipIdentifier);

        return [
            'module' => 'MerchantAccount',
            'status' => 'success',
            'request' => $request->toArray(),
            'supports_legacy_account_password' => true,
            'supports_multi_franchisee_selection' => true,
            'password_upgrade' => [
                'required' => false,
                'reason' => 'seeded_test_account',
            ],
            'wechat_session' => null,
            'token' => $accessToken,
            'session_id' => $sessionId,
            'currentStoreId' => $currentStoreId,
            'current_store_id' => $currentStoreId,
            'currentStore' => $currentStore,
            'current_store' => $currentStore,
            'session' => [
                'accessToken' => $accessToken,
                'access_token' => $accessToken,
                'token' => $accessToken,
                'sessionId' => $sessionId,
                'session_id' => $sessionId,
                'storeAuthcode' => null,
                'store_authcode' => null,
            ],
            'account' => [
                'id' => (int) $merchantUser->id,
                'account' => $account,
                'display_name' => (string) $merchantUser->display_name,
                'nickname' => (string) $merchantUser->display_name,
                'mobile' => (string) ($merchantUser->mobile ?? ''),
                'roles' => [$positionCode],
                'account_type' => $positionCode,
            ],
            'membership' => [
                'membership_id' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'franchisee_name' => (string) ($currentStore['franchisee_name'] ?? '测试加盟商'),
                'position_code' => $positionCode,
                'default_store_id' => $currentStoreId,
                'visibleStores' => [$currentStore],
            ],
            'memberships' => [
                [
                    'membership_id' => $membershipIdentifier,
                    'franchisee_id' => $franchiseeId,
                    'franchisee_name' => (string) ($currentStore['franchisee_name'] ?? '测试加盟商'),
                    'position_code' => $positionCode,
                    'default_store_id' => $currentStoreId,
                    'visibleStores' => [$currentStore],
                ],
            ],
            'permissionSummary' => [
                'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                'authList' => $authList,
                'permissionCodes' => $permissionCodes,
            ],
            'legacy' => [
                'franchiseeData' => [
                    'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                    'authList' => $authList,
                    'storeId' => $currentStoreId,
                    'storeName' => $currentStore['store_name'] ?? $currentStore['name'] ?? '',
                    'accountType' => $positionCode,
                    'nickname' => (string) $merchantUser->display_name,
                    'phone' => (string) ($merchantUser->mobile ?? ''),
                ],
            ],
            'message' => 'Merchant seeded test account login succeeded.',
        ];
    }

    /**
     * Provide a deterministic local-only demo merchant account that points to a
     * real open store so the new merchant frontend can complete the booking
     * lifecycle together with the user demo account.
     *
     * @return array<string, mixed>|null
     */
    private function resolveLocalDemoContext(MerchantLoginRequest $request): ?array
    {
        if (! app()->environment('local')) {
            return null;
        }

        $account = trim($request->account);
        $profile = $this->resolveLocalDemoProfile($account);

        if ($profile === null || $request->password !== $profile['password']) {
            return null;
        }

        $resolved = $this->buildLocalDemoContext($account, $profile, $request->storeId);
        if ($resolved !== null) {
            return $resolved;
        }

        $currentStoreId = (int) ($request->storeId ?? ($profile['default_store_id'] ?? 1));
        $merchantUserId = 1;
        $franchiseeId = (int) ($profile['franchisee_id'] ?? 100);
        $membershipIdentifier = 'local-' . str_replace('_', '-', $account) . '-store-' . $currentStoreId;
        $positionCode = (string) $profile['position_code'];

        try {
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        } catch (\Throwable) {
            $currentStoreId = (int) ($profile['default_store_id'] ?? 1);
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        }

        $permissionCodes = $this->permissionCodesForPosition($positionCode);
        $authList = $this->legacyAuthListForPosition($positionCode);
        $accessToken = (string) $profile['token'];
        $sessionId = (string) $profile['session_id'];

        return [
            'module' => 'MerchantAccount',
            'status' => 'success',
            'request' => $request->toArray(),
            'supports_legacy_account_password' => true,
            'supports_multi_franchisee_selection' => false,
            'password_upgrade' => [
                'required' => false,
                'reason' => 'local_demo_account',
            ],
            'wechat_session' => null,
            'login_result' => [
                'access_token' => $accessToken,
                'session_id' => $sessionId,
                'merchant_user_id' => $merchantUserId,
                'membership_identifier' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'current_store_id' => $currentStoreId,
                'data_scope_version' => 1,
                'requires_wechat_bind' => false,
                'requires_password_upgrade' => false,
                'position_code' => $positionCode,
                'account_options' => [
                    [
                        'membership_identifier' => $membershipIdentifier,
                        'franchisee_id' => $franchiseeId,
                        'franchisee_name' => (string) ($currentStore['franchisee_name'] ?? '东莞樟木头樟罗店'),
                        'position_code' => $positionCode,
                        'default_store_id' => $currentStoreId,
                        'legacy_staff_id' => 96,
                        'store_count' => 1,
                        'requires_password_upgrade' => false,
                    ],
                ],
                'legacy' => [
                    'account' => $account,
                    'franchiseeData' => [
                        'com_id' => $franchiseeId,
                        'com_name' => (string) ($currentStore['franchisee_name'] ?? '东莞樟木头樟罗店'),
                        'store_id' => $currentStoreId,
                        'account_type' => $positionCode,
                    ],
                    'wx_login_reserved' => false,
                ],
            ],
            'token' => $accessToken,
            'session_id' => $sessionId,
            'currentStoreId' => $currentStoreId,
            'current_store_id' => $currentStoreId,
            'currentStore' => $currentStore,
            'current_store' => $currentStore,
            'session' => [
                'accessToken' => $accessToken,
                'access_token' => $accessToken,
                'token' => $accessToken,
                'sessionId' => $sessionId,
                'session_id' => $sessionId,
                'storeAuthcode' => null,
                'store_authcode' => null,
            ],
            'account' => [
                'id' => $merchantUserId,
                'account' => $account,
                'display_name' => '本地联调商户',
                'nickname' => '本地联调商户',
                'mobile' => '13631756618',
                'roles' => [$positionCode],
                'account_type' => $positionCode,
            ],
            'membership' => [
                'membership_id' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'franchisee_name' => (string) ($currentStore['franchisee_name'] ?? '东莞樟木头樟罗店'),
                'position_code' => $positionCode,
                'default_store_id' => $currentStoreId,
                'visibleStores' => [$currentStore],
            ],
            'memberships' => [
                [
                    'membership_id' => $membershipIdentifier,
                    'franchisee_id' => $franchiseeId,
                    'franchisee_name' => (string) ($currentStore['franchisee_name'] ?? '东莞樟木头樟罗店'),
                    'position_code' => $positionCode,
                    'default_store_id' => $currentStoreId,
                    'visibleStores' => [$currentStore],
                ],
            ],
            'permissionSummary' => [
                'auth' => 1,
                'authList' => $authList,
                'permissionCodes' => $permissionCodes,
            ],
            'legacy' => [
                'franchiseeData' => [
                    'auth' => 1,
                    'authList' => $authList,
                    'storeId' => $currentStoreId,
                    'storeName' => (string) ($currentStore['store_name'] ?? $currentStore['name'] ?? ''),
                    'accountType' => $positionCode,
                    'nickname' => '本地联调商户',
                    'phone' => '13631756618',
                ],
            ],
            'message' => 'Merchant local demo account login succeeded.',
        ];
    }

    /**
     * @return list<string>
     */
    public function permissionCodesForPosition(string $positionCode): array
    {
        $base = [
            'merchant.menu.dashboard.stats',
            'dashboard.stats.view',
            'merchant.menu.room.manage',
            'room.view',
            'merchant.menu.order.manage',
            'order.view',
        ];

        return match ($positionCode) {
            'agent_admin' => array_values(array_unique([
                ...$base,
                'merchant.super',
                'merchant.menu.store.config',
                'store.view',
                'store.update',
                'merchant.menu.pricing.rules',
                'pricing.rule.view',
                'pricing.rule.update',
                'merchant.menu.member.manage',
                'member.view',
                'member.update',
                'merchant.menu.cleaning.manage',
                'cleaning.task.view',
                'cleaning.task.assign',
                'merchant.menu.device.public',
                'device.public.view',
                'device.public.update',
                'merchant.menu.device.video',
                'device.video.view',
                'device.video.update',
                'finance.wallet.view',
                'finance.withdraw.manage',
            ])),
            'store_manager' => array_values(array_unique([
                ...$base,
                'merchant.menu.store.config',
                'store.view',
                'store.update',
                'merchant.menu.cleaning.manage',
                'cleaning.task.view',
                'cleaning.task.assign',
                'merchant.menu.device.public',
                'device.public.view',
                'device.public.update',
                'finance.wallet.view',
            ])),
            'cleaner' => [
                'merchant.menu.cleaning.manage',
                'cleaning.task.view',
                'room.view',
            ],
            default => $base,
        };
    }

    /**
     * @return list<string>
     */
    public function legacyAuthListForPosition(string $positionCode): array
    {
        return match ($positionCode) {
            'agent_admin' => ['1', '20', '21', '22', '24', '31', '32', '33', '41', '42', '43'],
            'store_manager' => ['1', '21', '24', '31', '32', '41', '42', '43'],
            'cleaner' => ['24'],
            default => ['1', '31'],
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveSeededAccountContextByAccount(
        string $account,
        ?int $requestedStoreId = null,
        ?string $sessionId = null,
        ?string $token = null
    ): ?array {
        $account = trim($account);
        if ($account === '' || ! Schema::hasTable('merchant_user_identities') || ! Schema::hasTable('merchant_users')) {
            return null;
        }

        $identity = DB::table('merchant_user_identities')
            ->where('identity_type', 'account')
            ->where('identifier', $account)
            ->where('identity_status', 'active')
            ->first();

        if ($identity === null) {
            return null;
        }

        $merchantUser = DB::table('merchant_users')
            ->where('id', $identity->merchant_user_id)
            ->whereNull('deleted_at')
            ->first();

        if ($merchantUser === null || (string) $merchantUser->status !== 'active') {
            return null;
        }

        $roleRows = $this->loadMerchantRoleRows((int) $merchantUser->id);
        $visibleStores = $this->resolveVisibleStoresForMerchantUser((int) $merchantUser->id, $roleRows);
        $currentStoreId = $this->pickCurrentStoreId(
            $requestedStoreId,
            $visibleStores,
            $merchantUser->default_store_id ?? null,
        );

        if ($currentStoreId === null) {
            $currentStoreId = (int) ($merchantUser->default_store_id ?? 17);
        }

        try {
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        } catch (\Throwable) {
            $fallbackStoreId = $this->pickFallbackStoreId($visibleStores, 17);
            $currentStoreId = $fallbackStoreId;
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        }

        $visibleStores = $this->mergeVisibleStores($visibleStores, [$currentStore]);
        $primaryRoleRow = $this->pickPrimaryRoleRow($roleRows, $currentStoreId);
        $positionCode = (string) ($primaryRoleRow['role_code'] ?? $merchantUser->account_type_hint ?? 'staff');
        $franchiseeId = (int) (
            $primaryRoleRow['franchisee_id']
            ?? $merchantUser->default_franchisee_id
            ?? ($currentStore['franchisee_id'] ?? 0)
        );
        $membershipIdentifier = (string) (
            $primaryRoleRow['membership_identifier']
            ?? sprintf('seeded-%s-store-%s', $merchantUser->id, $currentStoreId)
        );
        $permissionCodes = $this->permissionCodesForPosition($positionCode);
        $authList = $this->legacyAuthListForPosition($positionCode);
        $accessToken = $token && trim($token) !== '' ? trim($token) : sprintf('merchant-token-%s', $account);
        $resolvedSessionId = $sessionId && trim($sessionId) !== '' ? trim($sessionId) : sprintf('merchant-session-%s', $membershipIdentifier);
        $franchiseeName = (string) ($currentStore['franchisee_name'] ?? $primaryRoleRow['franchisee_name'] ?? '测试加盟商');

        return [
            'module' => 'MerchantAccount',
            'status' => 'success',
            'supports_legacy_account_password' => true,
            'supports_multi_franchisee_selection' => count($visibleStores) > 1,
            'password_upgrade' => [
                'required' => false,
                'reason' => 'seeded_test_account',
            ],
            'wechat_session' => null,
            'token' => $accessToken,
            'session_id' => $resolvedSessionId,
            'currentStoreId' => $currentStoreId,
            'current_store_id' => $currentStoreId,
            'currentStore' => $currentStore,
            'current_store' => $currentStore,
            'session' => [
                'accessToken' => $accessToken,
                'access_token' => $accessToken,
                'token' => $accessToken,
                'sessionId' => $resolvedSessionId,
                'session_id' => $resolvedSessionId,
                'storeAuthcode' => null,
                'store_authcode' => null,
            ],
            'account' => [
                'id' => (int) $merchantUser->id,
                'account' => $account,
                'display_name' => (string) $merchantUser->display_name,
                'nickname' => (string) $merchantUser->display_name,
                'mobile' => (string) ($merchantUser->mobile ?? ''),
                'roles' => [$positionCode],
                'account_type' => $positionCode,
            ],
            'membership' => [
                'membership_id' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'franchisee_name' => $franchiseeName,
                'position_code' => $positionCode,
                'default_store_id' => $currentStoreId,
                'visibleStores' => $visibleStores,
            ],
            'memberships' => [
                [
                    'membership_id' => $membershipIdentifier,
                    'franchisee_id' => $franchiseeId,
                    'franchisee_name' => $franchiseeName,
                    'position_code' => $positionCode,
                    'default_store_id' => $currentStoreId,
                    'visibleStores' => $visibleStores,
                ],
            ],
            'permissionSummary' => [
                'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                'authList' => $authList,
                'permissionCodes' => $permissionCodes,
            ],
            'legacy' => [
                'franchiseeData' => [
                    'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                    'authList' => $authList,
                    'storeId' => $currentStoreId,
                    'storeName' => (string) ($currentStore['store_name'] ?? $currentStore['name'] ?? ''),
                    'accountType' => $positionCode,
                    'nickname' => (string) $merchantUser->display_name,
                    'phone' => (string) ($merchantUser->mobile ?? ''),
                ],
            ],
            'message' => 'Merchant seeded account context restored.',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildLocalDemoContext(string $account, array $profile, ?int $requestedStoreId = null): ?array
    {
        $visibleStoreIds = isset($profile['visible_store_ids']) && is_array($profile['visible_store_ids'])
            ? array_values(array_unique(array_map('intval', $profile['visible_store_ids'])))
            : [1];
        $visibleStores = $this->loadStoresByIds($visibleStoreIds);
        $currentStoreId = $this->pickCurrentStoreId($requestedStoreId, $visibleStores, $profile['default_store_id'] ?? null);

        if ($currentStoreId === null) {
            $currentStoreId = $this->pickFallbackStoreId($visibleStores, 1);
        }

        try {
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        } catch (\Throwable) {
            $currentStoreId = $this->pickFallbackStoreId($visibleStores, 1);
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        }

        $visibleStores = $this->mergeVisibleStores($visibleStores, [$currentStore]);
        $merchantUserId = (int) ($profile['merchant_user_id'] ?? 1);
        $positionCode = (string) ($profile['position_code'] ?? 'store_manager');
        $franchiseeId = (int) ($profile['franchisee_id'] ?? ($currentStore['franchisee_id'] ?? 4));
        $franchiseeName = (string) ($currentStore['franchisee_name'] ?? ($profile['franchisee_name'] ?? '本地联调加盟商'));
        $membershipIdentifier = (string) ($profile['membership_identifier'] ?? ('local-' . str_replace('_', '-', $account) . '-multi-store'));
        $permissionCodes = $this->permissionCodesForPosition($positionCode);
        $authList = $this->legacyAuthListForPosition($positionCode);
        $accessToken = (string) ($profile['token'] ?? ('merchant-token-' . $account));
        $sessionId = (string) ($profile['session_id'] ?? ('merchant-session-' . $account . '-store-' . $currentStoreId));
        $displayName = (string) ($profile['display_name'] ?? '本地联调商户');
        $mobile = (string) ($profile['mobile'] ?? '13631756618');

        return [
            'module' => 'MerchantAccount',
            'status' => 'success',
            'supports_legacy_account_password' => true,
            'supports_multi_franchisee_selection' => count($visibleStores) > 1,
            'password_upgrade' => [
                'required' => false,
                'reason' => 'local_demo_account',
            ],
            'wechat_session' => null,
            'login_result' => [
                'access_token' => $accessToken,
                'session_id' => $sessionId,
                'merchant_user_id' => $merchantUserId,
                'membership_identifier' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'current_store_id' => $currentStoreId,
                'data_scope_version' => 1,
                'requires_wechat_bind' => false,
                'requires_password_upgrade' => false,
                'position_code' => $positionCode,
                'account_options' => [
                    [
                        'membership_identifier' => $membershipIdentifier,
                        'franchisee_id' => $franchiseeId,
                        'franchisee_name' => $franchiseeName,
                        'position_code' => $positionCode,
                        'default_store_id' => $currentStoreId,
                        'legacy_staff_id' => 96,
                        'store_count' => count($visibleStores),
                        'requires_password_upgrade' => false,
                    ],
                ],
                'legacy' => [
                    'account' => $account,
                    'franchiseeData' => [
                        'com_id' => $franchiseeId,
                        'com_name' => $franchiseeName,
                        'store_id' => $currentStoreId,
                        'account_type' => $positionCode,
                    ],
                    'wx_login_reserved' => false,
                ],
            ],
            'token' => $accessToken,
            'session_id' => $sessionId,
            'currentStoreId' => $currentStoreId,
            'current_store_id' => $currentStoreId,
            'currentStore' => $currentStore,
            'current_store' => $currentStore,
            'session' => [
                'accessToken' => $accessToken,
                'access_token' => $accessToken,
                'token' => $accessToken,
                'sessionId' => $sessionId,
                'session_id' => $sessionId,
                'storeAuthcode' => null,
                'store_authcode' => null,
            ],
            'account' => [
                'id' => $merchantUserId,
                'account' => $account,
                'display_name' => $displayName,
                'nickname' => $displayName,
                'mobile' => $mobile,
                'roles' => [$positionCode],
                'account_type' => $positionCode,
            ],
            'membership' => [
                'membership_id' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'franchisee_name' => $franchiseeName,
                'position_code' => $positionCode,
                'default_store_id' => $currentStoreId,
                'visibleStores' => $visibleStores,
            ],
            'memberships' => [[
                'membership_id' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'franchisee_name' => $franchiseeName,
                'position_code' => $positionCode,
                'default_store_id' => $currentStoreId,
                'visibleStores' => $visibleStores,
            ]],
            'permissionSummary' => [
                'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                'authList' => $authList,
                'permissionCodes' => $permissionCodes,
            ],
            'legacy' => [
                'franchiseeData' => [
                    'auth' => in_array($positionCode, ['agent_admin', 'store_manager'], true) ? 1 : 0,
                    'authList' => $authList,
                    'storeId' => $currentStoreId,
                    'storeName' => (string) ($currentStore['store_name'] ?? $currentStore['name'] ?? ''),
                    'accountType' => $positionCode,
                    'nickname' => $displayName,
                    'phone' => $mobile,
                ],
            ],
            'message' => 'Merchant local demo account context restored.',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveLocalDemoProfile(string $account): ?array
    {
        $profiles = [
            'demo' => [
                'password' => '123456',
                'position_code' => 'store_manager',
                'token' => 'merchant-token-demo',
                'session_id' => 'merchant-session-local-demo-store-1',
                'display_name' => 'Local Demo Merchant',
                'mobile' => '13631756618',
                'merchant_user_id' => 1,
                'franchisee_id' => 100,
                'default_store_id' => 1,
                'visible_store_ids' => [1],
            ],
            'test_owner_17' => [
                'password' => 'Test@123456',
                'position_code' => 'agent_admin',
                'token' => 'merchant-token-test-owner-17',
                'session_id' => 'merchant-session-test-owner-17-store-2',
                'display_name' => 'Local Test Owner',
                'mobile' => '13631756618',
                'merchant_user_id' => 1,
                'franchisee_id' => 200,
                'default_store_id' => 2,
                'visible_store_ids' => [1, 2],
            ],
            'test_manager_17' => [
                'password' => 'Test@123456',
                'position_code' => 'store_manager',
                'token' => 'merchant-token-test-manager-17',
                'session_id' => 'merchant-session-test-manager-17-store-2',
                'display_name' => 'Local Test Manager',
                'mobile' => '13631756619',
                'merchant_user_id' => 1,
                'franchisee_id' => 200,
                'default_store_id' => 2,
                'visible_store_ids' => [2],
            ],
            'test_cleaner_17' => [
                'password' => 'Test@123456',
                'position_code' => 'cleaner',
                'token' => 'merchant-token-test-cleaner-17',
                'session_id' => 'merchant-session-test-cleaner-17-store-2',
                'display_name' => 'Local Test Cleaner',
                'mobile' => '13631756620',
                'merchant_user_id' => 1,
                'franchisee_id' => 200,
                'default_store_id' => 2,
                'visible_store_ids' => [2],
            ],
        ];

        return $profiles[$account] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadMerchantRoleRows(int $merchantUserId): array
    {
        if ($merchantUserId <= 0 || ! Schema::hasTable('merchant_user_roles') || ! Schema::hasTable('merchant_roles')) {
            return [];
        }

        return DB::table('merchant_user_roles')
            ->join('merchant_roles', 'merchant_user_roles.role_id', '=', 'merchant_roles.id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'merchant_user_roles.franchisee_id')
            ->where('merchant_user_roles.merchant_user_id', $merchantUserId)
            ->where('merchant_user_roles.status', 'active')
            ->orderByRaw('merchant_user_roles.store_id IS NULL')
            ->orderByDesc('merchant_user_roles.updated_at')
            ->get([
                'merchant_user_roles.membership_identifier',
                'merchant_user_roles.franchisee_id',
                'merchant_user_roles.store_id',
                'merchant_roles.role_code',
                'merchant_roles.role_name',
                'franchisees.name as franchisee_name',
            ])
            ->map(static fn ($row): array => [
                'membership_identifier' => $row->membership_identifier,
                'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'role_code' => (string) $row->role_code,
                'role_name' => (string) $row->role_name,
                'franchisee_name' => $row->franchisee_name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param list<array<string, mixed>> $roleRows
     * @return list<array<string, mixed>>
     */
    private function resolveVisibleStoresForMerchantUser(int $merchantUserId, array $roleRows): array
    {
        $storeIds = [];

        foreach ($roleRows as $row) {
            $storeId = isset($row['store_id']) ? (int) $row['store_id'] : 0;
            if ($storeId > 0) {
                $storeIds[] = $storeId;
            }
        }

        if (Schema::hasTable('merchant_user_store_scopes')) {
            $scopeRows = DB::table('merchant_user_store_scopes')
                ->where('merchant_user_id', $merchantUserId)
                ->where('status', 'active')
                ->get(['store_id', 'store_ids_snapshot']);

            foreach ($scopeRows as $scopeRow) {
                if ($scopeRow->store_id !== null) {
                    $storeIds[] = (int) $scopeRow->store_id;
                }

                if (is_string($scopeRow->store_ids_snapshot) && trim($scopeRow->store_ids_snapshot) !== '') {
                    $decoded = json_decode($scopeRow->store_ids_snapshot, true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $storeId) {
                            if (is_numeric((string) $storeId)) {
                                $storeIds[] = (int) $storeId;
                            }
                        }
                    }
                }
            }
        }

        $storeIds = array_values(array_unique(array_filter($storeIds, static fn (int $id): bool => $id > 0)));
        return $this->loadStoresByIds($storeIds);
    }

    /**
     * @param list<int> $storeIds
     * @return list<array<string, mixed>>
     */
    private function loadStoresByIds(array $storeIds): array
    {
        $stores = [];

        foreach (array_values(array_unique($storeIds)) as $storeId) {
            try {
                $stores[] = $this->storeApplicationService->merchantShow((int) $storeId);
            } catch (\Throwable) {
                continue;
            }
        }

        return $this->mergeVisibleStores($stores, []);
    }

    /**
     * @param list<array<string, mixed>> $stores
     * @param list<array<string, mixed>> $additionalStores
     * @return list<array<string, mixed>>
     */
    private function mergeVisibleStores(array $stores, array $additionalStores): array
    {
        $merged = [];

        foreach ([...$stores, ...$additionalStores] as $store) {
            if (! is_array($store)) {
                continue;
            }

            $storeId = (int) ($store['store_id'] ?? $store['storeId'] ?? $store['id'] ?? 0);
            if ($storeId <= 0) {
                continue;
            }

            $merged[$storeId] = $store;
        }

        return array_values($merged);
    }

    /**
     * @param list<array<string, mixed>> $visibleStores
     */
    private function pickCurrentStoreId(?int $requestedStoreId, array $visibleStores, mixed $defaultStoreId = null): ?int
    {
        $visibleStoreIds = array_values(array_filter(array_map(
            static fn (array $store): int => (int) ($store['store_id'] ?? $store['storeId'] ?? $store['id'] ?? 0),
            $visibleStores
        )));

        if ($requestedStoreId !== null && in_array($requestedStoreId, $visibleStoreIds, true)) {
            return $requestedStoreId;
        }

        $normalizedDefaultStoreId = is_numeric((string) $defaultStoreId) ? (int) $defaultStoreId : null;
        if ($normalizedDefaultStoreId !== null && in_array($normalizedDefaultStoreId, $visibleStoreIds, true)) {
            return $normalizedDefaultStoreId;
        }

        return $visibleStoreIds[0] ?? null;
    }

    /**
     * @param list<array<string, mixed>> $visibleStores
     */
    private function pickFallbackStoreId(array $visibleStores, int $fallbackStoreId): int
    {
        $picked = $this->pickCurrentStoreId(null, $visibleStores, null);
        return $picked ?? $fallbackStoreId;
    }

    /**
     * @param list<array<string, mixed>> $roleRows
     * @return array<string, mixed>|null
     */
    private function pickPrimaryRoleRow(array $roleRows, int $currentStoreId): ?array
    {
        foreach ($roleRows as $row) {
            if ((int) ($row['store_id'] ?? 0) === $currentStoreId) {
                return $row;
            }
        }

        return $roleRows[0] ?? null;
    }

    private function extractAccountFromToken(string $token): ?string
    {
        $token = trim($token);
        if ($token === '' || ! str_starts_with($token, 'merchant-token-')) {
            return null;
        }

        $account = substr($token, strlen('merchant-token-'));
        $account = trim($account);

        return $account !== '' ? $account : null;
    }

    private function displayNameForPosition(string $positionCode): string
    {
        return match ($positionCode) {
            'agent_admin' => '加盟商管理员',
            'store_manager' => '门店店长',
            'cleaner' => '门店保洁',
            default => '门店员工',
        };
    }

    private function mobileForPosition(string $positionCode): string
    {
        return match ($positionCode) {
            'agent_admin' => '13631756618',
            'store_manager' => '13631756619',
            'cleaner' => '13631756620',
            default => '13631756621',
        };
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function bindWechat(array $payload): array
    {
        $wechatCode = isset($payload['wechat_code']) ? (string) $payload['wechat_code'] : '';
        $session = $this->resolveWechatSession($wechatCode);

        return [
            'module' => 'MerchantAccount',
            'status' => 'placeholder',
            'supports_bind' => true,
            'supports_unbind' => true,
            'request' => [
                'merchant_user_id' => $payload['merchant_user_id'] ?? null,
                'wechat_code' => $wechatCode,
                'identity_type' => 'openid',
            ],
            'wechat_session' => $session,
            'message' => 'Merchant WeChat bind skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function logout(?string $sessionId): array
    {
        return [
            'module' => 'MerchantAccount',
            'status' => 'placeholder',
            'session_id' => $sessionId,
            'message' => 'Merchant logout skeleton is ready.',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildSampleLegacyRows(string $account): array
    {
        $normalizedAccount = trim($account) !== '' ? trim($account) : 'legacy_demo';
        $useCleanerProfile = str_contains(strtolower($normalizedAccount), 'clean');
        $useAgentProfile = str_contains(strtolower($normalizedAccount), 'agent');

        return [
            [
                'id' => 1001,
                'account' => $normalizedAccount,
                'realname' => 'Legacy Manager',
                'mobile' => '13800000001',
                'password' => '5f4dcc3b5aa765d61d8327deb882cf99',
                'com_id' => 2001,
                'com_name' => 'North Franchise',
                'account_type' => $useCleanerProfile ? 'cleaner' : 'store_manager',
                'openid' => 'legacy-openid-1001',
                'unionid' => 'legacy-unionid-1001',
                'session_key' => 'legacy-session-key-1001',
                'wx_last_store_id' => 3001,
                'wx_last_login_time' => '2026-06-04 08:00:00',
                'status' => 1,
            ],
            [
                'id' => 1002,
                'account' => $normalizedAccount,
                'realname' => 'Legacy Alternate',
                'mobile' => '13800000002',
                'password' => '5f4dcc3b5aa765d61d8327deb882cf99',
                'com_id' => 2002,
                'com_name' => 'West Franchise',
                'account_type' => $useAgentProfile ? 'agent_admin' : 'staff',
                'openid' => null,
                'unionid' => null,
                'session_key' => null,
                'wx_last_store_id' => 3002,
                'wx_last_login_time' => '2026-06-04 09:00:00',
                'status' => 1,
            ],
        ];
    }

    /**
     * @param list<MerchantAccountOption> $options
     * @return list<array<string, mixed>>
     */
    private function serializeAccountOptions(array $options): array
    {
        return array_map(
            static fn (MerchantAccountOption $option): array => $option->toArray(),
            $options
        );
    }

    /**
     * @param list<MerchantAccountOption> $options
     */
    private function selectAccountOption(
        array $options,
        ?string $membershipIdentifier,
        ?int $franchiseeId
    ): ?MerchantAccountOption {
        foreach ($options as $option) {
            if ($membershipIdentifier !== null && $membershipIdentifier === $option->membershipIdentifier) {
                return $option;
            }

            if ($franchiseeId !== null && $franchiseeId === $option->franchiseeId) {
                return $option;
            }
        }

        return $options[0] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveWechatSession(?string $wechatCode): ?array
    {
        if ($wechatCode === null || trim($wechatCode) === '') {
            return null;
        }

        if ($this->wechatSessionGateway !== null) {
            return $this->wechatSessionGateway->exchangeCode($wechatCode);
        }

        return [
            'openid' => sprintf('fallback-openid-%s', $wechatCode),
            'unionid' => sprintf('fallback-unionid-%s', $wechatCode),
            'session_key' => sprintf('fallback-session-key-%s', $wechatCode),
            'expires_in' => 7200,
            'position_code_hint' => MerchantMembershipPositionCode::STORE_MANAGER->value,
        ];
    }
}
