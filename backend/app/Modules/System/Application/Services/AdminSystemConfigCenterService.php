<?php

declare(strict_types=1);

namespace App\Modules\System\Application\Services;

use App\Modules\System\Domain\DTO\AdminAccountContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

final class AdminSystemConfigCenterService
{
    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $groupCards = array_values(array_map(
            fn (array $group): array => $this->buildGroupCard($group['code']),
            $this->groupDefinitions(),
        ));

        $overrideCount = 0;
        $highRiskCount = 0;

        foreach ($groupCards as $card) {
            $overrideCount += (int) $card['overridden_entry_total'];
            $highRiskCount += (int) $card['high_risk_entry_total'];
        }

        $recentChangeTotal = 0;
        if (Schema::hasTable('config_change_logs')) {
            $recentChangeTotal = (int) DB::table('config_change_logs')
                ->where('config_type', 'like', 'system_config.%')
                ->count();
        }

        return [
            'summary_cards' => [
                'group_total' => count($groupCards),
                'overridden_entry_total' => $overrideCount,
                'high_risk_entry_total' => $highRiskCount,
                'recent_change_total' => $recentChangeTotal,
            ],
            'group_cards' => $groupCards,
            'risk_glossary' => [
                ['code' => 'low', 'label' => 'Low', 'description' => 'Display copy and non-critical toggle changes.'],
                ['code' => 'medium', 'label' => 'Medium', 'description' => 'Behavior changes that can affect one or more client flows.'],
                ['code' => 'high', 'label' => 'High', 'description' => 'Payment, storage, callback, or third-party integration parameters.'],
            ],
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $groupCode): array
    {
        $group = $this->resolveGroupDefinition($groupCode);
        $overrides = $this->loadOverrides($groupCode);
        $entries = [];

        foreach ($group['entries'] as $entry) {
            $entries[] = $this->mapEntryDefinition($groupCode, $entry, $overrides[$entry['config_key']] ?? null);
        }

        return [
            'group' => $this->buildGroupCard($groupCode),
            'entries' => $entries,
            'recent_changes' => $this->recentChanges($groupCode),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateGroup(string $groupCode, array $payload, AdminAccountContext $context): array
    {
        $group = $this->resolveGroupDefinition($groupCode);
        $entryDefinitions = collect($group['entries'])->keyBy('config_key');
        $requestedEntries = collect($payload['entries'] ?? [])->values();

        if ($requestedEntries->isEmpty()) {
            throw new InvalidArgumentException('No config entries submitted.');
        }

        $currentOverrides = $this->loadOverrides($groupCode);
        $beforeSnapshot = ['group_code' => $groupCode, 'entries' => []];
        $afterSnapshot = [
            'group_code' => $groupCode,
            'entries' => [],
            'change_note' => isset($payload['change_note']) ? trim((string) $payload['change_note']) : null,
        ];

        DB::transaction(function () use (
            $groupCode,
            $entryDefinitions,
            $requestedEntries,
            $currentOverrides,
            $context,
            &$beforeSnapshot,
            &$afterSnapshot,
        ): void {
            foreach ($requestedEntries as $requestedEntry) {
                $configKey = trim((string) ($requestedEntry['config_key'] ?? ''));
                $definition = $entryDefinitions->get($configKey);

                if (!is_array($definition)) {
                    throw new InvalidArgumentException(sprintf('Unsupported config key [%s].', $configKey));
                }

                $normalizedValue = $this->normalizeIncomingValue(
                    $requestedEntry['value'] ?? null,
                    (string) $definition['value_type'],
                );

                $beforeSnapshot['entries'][$configKey] = $currentOverrides[$configKey]['value'] ?? null;
                $afterSnapshot['entries'][$configKey] = $normalizedValue;

                DB::table('system_config_entries')->updateOrInsert(
                    [
                        'group_code' => $groupCode,
                        'config_key' => $configKey,
                    ],
                    [
                        'value_type' => (string) $definition['value_type'],
                        'value_json' => $this->encodeJson($normalizedValue),
                        'is_secret' => (bool) ($definition['is_secret'] ?? false),
                        'risk_level' => (string) ($definition['risk_level'] ?? 'low'),
                        'client_surface' => implode(',', $definition['client_surfaces'] ?? []),
                        'description' => (string) ($definition['description'] ?? ''),
                        'updated_by' => $context->id,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            }

            if (Schema::hasTable('config_change_logs')) {
                DB::table('config_change_logs')->insert([
                    'config_type' => 'system_config.'.$groupCode,
                    'version_no' => sprintf('cfg-%s-%s', $groupCode, now()->format('YmdHis')),
                    'scope_type' => 'platform',
                    'scope_id' => null,
                    'change_action' => 'publish',
                    'before_payload' => $this->encodeJson($beforeSnapshot),
                    'after_payload' => $this->encodeJson($afterSnapshot),
                    'operator_id' => $context->id,
                    'operator_type' => 'admin',
                    'trace_id' => $this->traceId(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return $this->group($groupCode);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentChanges(string $groupCode): array
    {
        if (!Schema::hasTable('config_change_logs')) {
            return [];
        }

        return DB::table('config_change_logs')
            ->where('config_type', 'system_config.'.$groupCode)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(function (object $row): array {
                $after = $this->decodeJson((string) ($row->after_payload ?? ''));
                return [
                    'id' => (int) $row->id,
                    'version_no' => (string) $row->version_no,
                    'change_action' => (string) $row->change_action,
                    'changed_keys' => array_keys((array) ($after['entries'] ?? [])),
                    'operator_id' => $row->operator_id ? (int) $row->operator_id : null,
                    'operator_type' => (string) ($row->operator_type ?? 'admin'),
                    'trace_id' => (string) ($row->trace_id ?? ''),
                    'created_at' => $this->toString($row->created_at),
                    'before_payload' => $this->decodeJson((string) ($row->before_payload ?? '')),
                    'after_payload' => $after,
                ];
            })
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildGroupCard(string $groupCode): array
    {
        $group = $this->resolveGroupDefinition($groupCode);
        $overrides = $this->loadOverrides($groupCode);
        $highRiskCount = count(array_filter(
            $group['entries'],
            static fn (array $entry): bool => ($entry['risk_level'] ?? 'low') === 'high',
        ));

        return [
            'code' => $group['code'],
            'label' => $group['label'],
            'description' => $group['description'],
            'entry_total' => count($group['entries']),
            'overridden_entry_total' => count($overrides),
            'high_risk_entry_total' => $highRiskCount,
            'client_surfaces' => $group['client_surfaces'],
            'last_updated_at' => $this->latestUpdatedAt($groupCode),
        ];
    }

    /**
     * @param array<string, mixed> $entry
     * @param array<string, mixed>|null $override
     * @return array<string, mixed>
     */
    private function mapEntryDefinition(string $groupCode, array $entry, ?array $override): array
    {
        $defaultValue = $this->resolveDefaultValue($entry);
        $isOverridden = is_array($override);
        $effectiveValue = $isOverridden ? $override['value'] : $defaultValue;
        $isSecret = (bool) ($entry['is_secret'] ?? false);

        return [
            'group_code' => $groupCode,
            'config_key' => $entry['config_key'],
            'label' => $entry['label'],
            'description' => $entry['description'],
            'input_type' => $entry['input_type'],
            'value_type' => $entry['value_type'],
            'risk_level' => $entry['risk_level'],
            'client_surfaces' => $entry['client_surfaces'],
            'is_secret' => $isSecret,
            'is_overridden' => $isOverridden,
            'default_source' => $entry['default_source'] ?? 'literal',
            'default_value' => $isSecret ? null : $defaultValue,
            'effective_value' => $isSecret ? null : $effectiveValue,
            'has_effective_value' => $effectiveValue !== null && $effectiveValue !== '',
            'masked_value' => $isSecret ? $this->maskValue($effectiveValue) : null,
            'placeholder' => $entry['placeholder'] ?? null,
            'options' => $entry['options'] ?? [],
            'updated_at' => $override['updated_at'] ?? null,
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadOverrides(string $groupCode): array
    {
        if (!Schema::hasTable('system_config_entries')) {
            return [];
        }

        return DB::table('system_config_entries')
            ->where('group_code', $groupCode)
            ->get(['config_key', 'value_json', 'updated_at'])
            ->reduce(
                function (array $carry, object $row): array {
                    $carry[(string) $row->config_key] = [
                        'value' => $this->decodeJsonValue($row->value_json),
                        'updated_at' => $this->toString($row->updated_at),
                    ];
                    return $carry;
                },
                [],
            );
    }

    private function latestUpdatedAt(string $groupCode): ?string
    {
        if (!Schema::hasTable('system_config_entries')) {
            return null;
        }

        $value = DB::table('system_config_entries')
            ->where('group_code', $groupCode)
            ->max('updated_at');

        return $this->toString($value);
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function resolveDefaultValue(array $entry): mixed
    {
        if (array_key_exists('default_value', $entry)) {
            return $entry['default_value'];
        }

        $path = $entry['default_config_path'] ?? null;
        if (!is_string($path) || $path === '') {
            return null;
        }

        return config($path);
    }

    private function normalizeIncomingValue(mixed $value, string $valueType): mixed
    {
        return match ($valueType) {
            'boolean' => (bool) $value,
            'number' => is_numeric($value) ? 0 + $value : 0,
            'json' => is_string($value) ? $this->decodeJson($value) : $value,
            default => is_string($value) ? trim($value) : $value,
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function groupDefinitions(): array
    {
        return [
            [
                'code' => 'payment',
                'label' => '支付配置',
                'description' => '统一管理微信、汇付、富友及余额/现金开关，供支付链路和回调链路复用。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('wechat.merchant_id', '微信商户号', 'password', 'string', 'high', ['admin', 'merchant', 'user'], 'payment_center.channels.wechat.merchant_id', '用于微信支付签约主体。'),
                    $this->entry('wechat.app_id', '微信 AppID', 'text', 'string', 'high', ['admin', 'merchant', 'user'], 'payment_center.channels.wechat.app_id', '用于支付拉起和回调关联。'),
                    $this->entry('wechat.notify_url', '微信回调地址', 'url', 'string', 'high', ['admin', 'merchant', 'user'], 'payment_center.channels.wechat.notify_url', '支付结果回调地址。'),
                    $this->entry('huifu.merchant_id', '汇付商户号', 'password', 'string', 'high', ['admin'], 'payment_center.channels.huifu.merchant_id', '汇付渠道商户号。'),
                    $this->entry('huifu.app_id', '汇付应用号', 'text', 'string', 'medium', ['admin'], 'payment_center.channels.huifu.app_id', '汇付应用标识。'),
                    $this->entry('huifu.notify_url', '汇付回调地址', 'url', 'string', 'medium', ['admin'], 'payment_center.channels.huifu.notify_url', '汇付回调地址。'),
                    $this->entry('fuyou.merchant_id', '富友商户号', 'password', 'string', 'high', ['admin'], 'payment_center.channels.fuyou.merchant_id', '富友渠道商户号。'),
                    $this->entry('fuyou.app_id', '富友应用号', 'text', 'string', 'medium', ['admin'], 'payment_center.channels.fuyou.app_id', '富友应用标识。'),
                    $this->entry('fuyou.notify_url', '富友回调地址', 'url', 'string', 'medium', ['admin'], 'payment_center.channels.fuyou.notify_url', '富友回调地址。'),
                    $this->entry('balance.enabled', '余额支付开关', 'switch', 'boolean', 'medium', ['admin', 'user'], 'payment_center.channels.balance.enabled', '控制余额支付能力。'),
                    $this->entry('cash.enabled', '现金收款开关', 'switch', 'boolean', 'low', ['admin', 'merchant'], 'payment_center.channels.cash.enabled', '控制线下现金渠道。'),
                ],
            ],
            [
                'code' => 'oss',
                'label' => 'OSS 配置',
                'description' => '统一管理文件存储默认盘和 S3/OSS 连接参数，供内容、门店媒体和证据链复用。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    array_merge(
                        $this->entry('filesystem.default_disk', '默认存储盘', 'select', 'string', 'medium', ['admin', 'merchant', 'user'], 'filesystems.default', '用于上传和读取静态资源。'),
                        ['options' => [
                            ['label' => 'local', 'value' => 'local'],
                            ['label' => 'public', 'value' => 'public'],
                            ['label' => 's3', 'value' => 's3'],
                        ]]
                    ),
                    $this->entry('s3.bucket', 'Bucket', 'text', 'string', 'high', ['admin', 'merchant', 'user'], 'filesystems.disks.s3.bucket', '对象存储 bucket。'),
                    $this->entry('s3.region', 'Region', 'text', 'string', 'medium', ['admin'], 'filesystems.disks.s3.region', '对象存储地域。'),
                    $this->entry('s3.endpoint', 'Endpoint', 'url', 'string', 'high', ['admin'], 'filesystems.disks.s3.endpoint', '对象存储访问域名。'),
                    $this->entry('s3.url', 'Public URL', 'url', 'string', 'medium', ['admin', 'merchant', 'user'], 'filesystems.disks.s3.url', '静态资源访问前缀。'),
                    $this->entry('s3.use_path_style_endpoint', 'Path Style Endpoint', 'switch', 'boolean', 'low', ['admin'], 'filesystems.disks.s3.use_path_style_endpoint', '兼容部分私有部署对象存储。'),
                ],
            ],
            [
                'code' => 'sms',
                'label' => '短信配置',
                'description' => '统一维护短信渠道、签名和核心通知模板，为预约、提现和登录提醒预留总控入口。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('sms.enabled', '短信总开关', 'switch', 'boolean', 'medium', ['admin', 'merchant', 'user'], null, '控制短信发送能力。', true),
                    $this->entry('sms.provider', '短信服务商', 'text', 'string', 'medium', ['admin'], null, '例如 aliyun / tencent。', false, '如 aliyun'),
                    $this->entry('sms.sign_name', '短信签名', 'text', 'string', 'medium', ['admin', 'user'], null, '短信签名内容。'),
                    $this->entry('sms.template_reservation_success', '预约成功模板', 'text', 'string', 'low', ['admin', 'user'], null, '预约成功通知模板编码。'),
                    $this->entry('sms.template_withdraw_notice', '提现通知模板', 'text', 'string', 'low', ['admin', 'merchant'], null, '提现审核通知模板编码。'),
                ],
            ],
            [
                'code' => 'third-party',
                'label' => '第三方平台配置',
                'description' => '管理抖音、美团等第三方平台的授权摘要、核销开关和跳转配置。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('douyin_voucher.service_id', '抖音服务商 ID', 'text', 'string', 'high', ['admin'], 'payment_center.channels.douyin_voucher.service_id', '用于抖音券核销路由。'),
                    $this->entry('meituan_voucher.service_id', '美团服务商 ID', 'text', 'string', 'high', ['admin'], 'payment_center.channels.meituan_voucher.service_id', '用于美团券核销路由。'),
                    $this->entry('third_party.writeoff_enabled', '核销总开关', 'switch', 'boolean', 'medium', ['admin', 'merchant'], null, '控制第三方券核销能力。', true),
                    $this->entry('third_party.authorization_redirect', '授权回跳地址', 'url', 'string', 'medium', ['admin'], null, '平台授权跳转回调地址。'),
                ],
            ],
            [
                'code' => 'official-account',
                'label' => 'Official Account',
                'description' => 'Manage service account notification switch, credentials, and template ids for order and booking reminders.',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('enabled', 'Enabled', 'switch', 'boolean', 'medium', ['admin'], null, 'Enable or disable official account notifications.', true),
                    $this->entry('app_id', 'App ID', 'text', 'string', 'high', ['admin'], null, 'Official account app id.', 'wxeb576fcd6c7a85ee'),
                    $this->entry('service_id', 'Service ID', 'text', 'string', 'high', ['admin'], null, 'Official account service id.', 'gh_34e779080b8c'),
                    $this->entry('app_secret', 'App Secret', 'password', 'string', 'high', ['admin'], null, 'Official account app secret.'),
                    $this->entry('token_cache_ttl_seconds', 'Token Cache TTL', 'text', 'number', 'medium', ['admin'], null, 'Access token cache ttl in seconds.', 7000),
                    $this->entry('templates.user_order_created', 'User Order Created Template', 'text', 'string', 'medium', ['admin'], null, 'Template id for notifying users after order creation.'),
                    $this->entry('templates.user_booking_start_day', 'User Booking Start Day Template', 'text', 'string', 'medium', ['admin'], null, 'Template id for booking start day reminders.'),
                    $this->entry('templates.user_booking_near_start', 'User Booking Near Start Template', 'text', 'string', 'medium', ['admin'], null, 'Template id for 30-minute pre-start reminders.'),
                    $this->entry('templates.merchant_order_created', 'Merchant Order Created Template', 'text', 'string', 'medium', ['admin'], null, 'Template id for merchant new-order notifications.'),
                    $this->entry('templates.merchant_order_started', 'Merchant Order Started Template', 'text', 'string', 'medium', ['admin'], null, 'Template id for merchant arrival notifications.'),
                    $this->entry('templates.merchant_order_completed', 'Merchant Order Completed Template', 'text', 'string', 'medium', ['admin'], null, 'Template id for merchant cleaning reminders.'),
                ],
            ],
            [
                'code' => 'business-switches',
                'label' => '业务功能开关',
                'description' => '统一管理预约、卡券、钱包、展示等核心业务开关，供三端消费。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('booking.enabled', '预约开关', 'switch', 'boolean', 'medium', ['admin', 'merchant', 'user'], null, '控制预约下单入口。', true),
                    $this->entry('coupon.enabled', '卡券开关', 'switch', 'boolean', 'medium', ['admin', 'merchant', 'user'], null, '控制卡券和优惠券入口。', true),
                    $this->entry('wallet.enabled', '钱包开关', 'switch', 'boolean', 'medium', ['admin', 'merchant', 'user'], null, '控制余额和提现相关入口。', true),
                    $this->entry('store.display.enabled', '门店展示开关', 'switch', 'boolean', 'low', ['admin', 'merchant', 'user'], null, '控制用户端门店展示。', true),
                    $this->entry('merchant.device.enabled', '商户设备页开关', 'switch', 'boolean', 'low', ['admin', 'merchant'], null, '控制商户端设备管理入口。', true),
                ],
            ],
            [
                'code' => 'menu-switches',
                'label' => '菜单开关',
                'description' => '预留三端菜单和导航显隐的总控开关，供前端按语义码或配置摘要消费。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('merchant.menu.wallet', '商户端钱包菜单', 'switch', 'boolean', 'low', ['merchant'], null, '控制商户端钱包菜单显隐。', true),
                    $this->entry('merchant.menu.device', '商户端设备菜单', 'switch', 'boolean', 'low', ['merchant'], null, '控制商户端设备菜单显隐。', true),
                    $this->entry('merchant.menu.cleaning', '商户端保洁菜单', 'switch', 'boolean', 'low', ['merchant'], null, '控制商户端保洁菜单显隐。', true),
                    $this->entry('user.nav.orders', '用户端订单导航', 'switch', 'boolean', 'low', ['user'], null, '控制用户端底部订单导航。', true),
                    $this->entry('user.nav.me', '用户端我的导航', 'switch', 'boolean', 'low', ['user'], null, '控制用户端底部我的导航。', true),
                    $this->entry('admin.menu.content', '后台内容菜单', 'switch', 'boolean', 'low', ['admin'], null, '控制后台内容运营菜单显隐。', true),
                ],
            ],
            [
                'code' => 'dictionaries',
                'label' => '字典配置',
                'description' => '统一维护订单、退款、房态等状态字典，避免三端散落硬编码。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('order.status', '订单状态字典', 'json', 'json', 'medium', ['admin', 'merchant', 'user'], null, '订单状态字典。', [
                        ['code' => 'pending_payment', 'label' => '待支付'],
                        ['code' => 'pending_use', 'label' => '待使用'],
                        ['code' => 'in_use', 'label' => '使用中'],
                        ['code' => 'completed', 'label' => '已完成'],
                        ['code' => 'cancelled', 'label' => '已取消'],
                    ]),
                    $this->entry('refund.status', '退款状态字典', 'json', 'json', 'medium', ['admin', 'merchant', 'user'], null, '退款状态字典。', [
                        ['code' => 'pending', 'label' => '待处理'],
                        ['code' => 'processing', 'label' => '处理中'],
                        ['code' => 'succeeded', 'label' => '已退款'],
                        ['code' => 'failed', 'label' => '失败'],
                    ]),
                    $this->entry('room.status', '房态字典', 'json', 'json', 'medium', ['admin', 'merchant', 'user'], null, '房间状态字典。', [
                        ['code' => 'idle', 'label' => '空闲'],
                        ['code' => 'in_use', 'label' => '使用中'],
                        ['code' => 'cleaning', 'label' => '待清洁'],
                        ['code' => 'maintenance', 'label' => '维护中'],
                        ['code' => 'locked', 'label' => '已锁定'],
                    ]),
                ],
            ],
            [
                'code' => 'copywriting',
                'label' => '文案配置',
                'description' => '统一管理平台说明、预约提示和提现说明等共用文案。',
                'client_surfaces' => ['admin', 'merchant', 'user'],
                'entries' => [
                    $this->entry('platform.notice', '平台说明文案', 'textarea', 'string', 'low', ['admin', 'merchant', 'user'], null, '平台级说明文案。', '请在修改高风险配置前确认回调地址、渠道证书和联调环境是否一致。'),
                    $this->entry('merchant.withdraw.notice', '商户提现说明', 'textarea', 'string', 'low', ['merchant'], null, '商户端提现说明。', '提现审核通过后将进入打款流程，若银行卡信息有误会在审核阶段退回。'),
                    $this->entry('user.booking.notice', '用户预约提示', 'textarea', 'string', 'low', ['user'], null, '用户端预约页面说明。', '预约成功后请按时到店，超时未到可能会触发预约释放规则。'),
                ],
            ],
        ];
    }

    /**
     * @param array<int, string> $clientSurfaces
     * @return array<string, mixed>
     */
    private function entry(
        string $configKey,
        string $label,
        string $inputType,
        string $valueType,
        string $riskLevel,
        array $clientSurfaces,
        ?string $defaultConfigPath,
        string $description,
        mixed $defaultValue = null,
        ?string $placeholder = null,
    ): array {
        $entry = [
            'config_key' => $configKey,
            'label' => $label,
            'input_type' => $inputType,
            'value_type' => $valueType,
            'risk_level' => $riskLevel,
            'client_surfaces' => $clientSurfaces,
            'description' => $description,
            'placeholder' => $placeholder,
            'is_secret' => $inputType === 'password',
            'default_source' => $defaultConfigPath ? 'config' : 'literal',
        ];

        if ($defaultConfigPath !== null) {
            $entry['default_config_path'] = $defaultConfigPath;
        } else {
            $entry['default_value'] = $defaultValue;
        }

        return $entry;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveGroupDefinition(string $groupCode): array
    {
        foreach ($this->groupDefinitions() as $group) {
            if ($group['code'] === $groupCode) {
                return $group;
            }
        }

        throw new InvalidArgumentException(sprintf('Unknown config group [%s].', $groupCode));
    }

    private function decodeJsonValue(mixed $value): mixed
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(string $value): array
    {
        if (trim($value) === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : [];
        } catch (\JsonException) {
            throw new InvalidArgumentException('JSON value is invalid.');
        }
    }

    private function encodeJson(mixed $value): string
    {
        try {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException($exception->getMessage(), previous: $exception);
        }
    }

    private function maskValue(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        if (mb_strlen($value) <= 4) {
            return str_repeat('*', mb_strlen($value));
        }

        return str_repeat('*', max(4, mb_strlen($value) - 4)).mb_substr($value, -4);
    }

    private function toString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return (string) $value;
    }

    private function traceId(): string
    {
        return app()->bound('request.trace_id')
            ? (string) app('request.trace_id')
            : '';
    }
}
