<script setup lang="ts">
import {
  CirclePlus,
  Delete,
  Download,
  EditPen,
  RefreshRight,
  Search,
} from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import adminBenefitApi, { type AdminBenefitTemplatePayload, type BenefitTemplateStatus } from '@/api/benefits';
import adminRoomApi, { type AdminRoomTypeItem } from '@/api/rooms';
import adminStoreApi from '@/api/stores';
import adminStoreGroupBuyingApi, {
  type StoreGroupBuyingOperationBenefitTemplate,
  type StoreGroupBuyingOperationResponse,
} from '@/api/storeGroupBuying';
import type {
  StoreGroupBuyingChannelSetting,
  StoreGroupBuyingSettings,
  StoreSummary,
  StoreThirdPartyBindingPayload,
} from '@/api/types/store';
import { toChineseStatus } from '@/utils/statusText';

type TabKey = 'channel-settings' | 'coupon-list';
type ChannelType = 'douyin_coupon' | 'meituan_coupon';
type CouponKind = 'third_party_coupon' | 'platform_coupon';

type CouponForm = {
  id: number | null;
  store_id: number | null;
  coupon_kind: CouponKind;
  template_no: string;
  name: string;
  status: BenefitTemplateStatus;
  channel_type: ChannelType;
  business_type: string;
  external_product_id: string;
  external_sku_id: string;
  coupon_intro: string;
  purchase_notice: string;
  usage_purpose: string;
  applicable_type: string;
  applicable_room_type_id: number;
  sale_amount: number;
  deduct_minutes: number;
  stock_total: number;
  claim_limit_per_user: number;
  distribution_method: string;
  valid_from: string;
  valid_until: string;
  claim_valid_days: number | null;
  reservation_start_at: string;
  reservation_end_at: string;
  reservation_weekdays_text: string;
  reservation_daily_ranges_text: string;
  usage_time_ranges_text: string;
  deposit_free: boolean;
  disable_weekend: boolean;
  disable_holiday: boolean;
};

const loading = ref(false);
const saving = ref(false);
const importing = ref(false);
const storeLoading = ref(false);
const channelSaving = ref(false);
const couponSaving = ref(false);
const roomTypeLoading = ref(false);
const activeTab = ref<TabKey>('channel-settings');
const couponDialogVisible = ref(false);

const storeOptions = ref<StoreSummary[]>([]);
const roomTypeOptions = ref<AdminRoomTypeItem[]>([]);
const detail = ref<StoreGroupBuyingOperationResponse | null>(null);
const draft = ref<StoreGroupBuyingSettings | null>(null);

const filters = reactive({
  store_id: '',
  keyword: '',
  coupon_channel: 'all',
  coupon_status: 'all',
});

const channelBindingDraft = ref<StoreThirdPartyBindingPayload[]>([]);
const couponForm = reactive<CouponForm>(createCouponForm());

const businessTypeTextMap: Record<string, string> = {
  general: '综合业态',
  private_room: '包间',
  table_tennis: '台球',
  chess_card: '棋牌',
  tea_room: '茶室',
  mahjong: '麻将',
  karaoke: 'K歌',
};

const channelOptions = [
  { label: '抖音团购', value: 'douyin_coupon' },
  { label: '美团团购', value: 'meituan_coupon' },
];

const couponKindOptions = [
  { label: '第三方团购券', value: 'third_party_coupon' },
  { label: '平台卡券', value: 'platform_coupon' },
];

const bindingStatusOptions = [
  { label: '草稿', value: 'draft' },
  { label: '已绑定', value: 'active' },
  { label: '已暂停', value: 'paused' },
  { label: '已解绑', value: 'unbound' },
];

const verifyModeOptions = [
  { label: '人工确认', value: 'manual' },
  { label: '自动核销', value: 'auto' },
];

const settlementModeOptions = [
  { label: '渠道直结', value: 'channel_direct' },
  { label: '商户结算', value: 'merchant_settlement' },
];

const saleStatusOptions = [
  { label: '草稿', value: 'draft' },
  { label: '启用中', value: 'active' },
  { label: '已暂停', value: 'paused' },
];

const couponStatusOptions = [
  { label: '草稿', value: 'draft' },
  { label: '启用', value: 'active' },
  { label: '停用', value: 'disabled' },
];

const distributionMethodOptions = [
  { label: '自动发放', value: 'auto' },
  { label: '手动发放', value: 'manual' },
];

const roomTypeSelectOptions = computed(() => [
  { label: '全部房型', value: 0 },
  ...roomTypeOptions.value.map((item) => ({
    label: item.name,
    value: item.id,
  })),
]);

const businessTypeOptions = computed(() => {
  const values = new Set<string>();
  const current = draft.value?.platform_group_buying.applicable_business_types ?? [];
  current.forEach((item) => values.add(item));
  storeOptions.value.forEach((store) => {
    if (store.primary_business_type) values.add(store.primary_business_type);
    (store.store_types || []).forEach((item) => values.add(item));
  });

  if (values.size === 0) {
    ['general', 'private_room', 'table_tennis', 'chess_card'].forEach((item) => values.add(item));
  }

  return Array.from(values).map((value) => ({
    value,
    label: businessTypeLabel(value),
  }));
});

const selectedStore = computed(() => {
  if (!filters.store_id) {
    return null;
  }

  return storeOptions.value.find((item) => String(item.id) === filters.store_id) ?? null;
});

const isPlatformCoupon = computed(() => couponForm.coupon_kind === 'platform_coupon');

const summaryCards = computed(() => {
  const summary = detail.value?.summary;
  return [
    {
      label: '第三方渠道绑定',
      value: detail.value?.third_party_bindings.total_bindings ?? 0,
      hint: '当前门店已经建立的渠道授权与绑定记录',
    },
    {
      label: '有效授权绑定',
      value: detail.value?.third_party_bindings.active_binding_count ?? 0,
      hint: '处于有效可用状态的第三方团购渠道数量',
    },
    {
      label: '第三方团购券',
      value: summary?.third_party_coupon_total ?? 0,
      hint: '当前门店已创建的第三方团购券商品数量',
    },
    {
      label: '卡券购买订单',
      value: summary?.benefit_order_total ?? 0,
      hint: '与团购券购买、发放和核销相关的订单总数',
    },
  ];
});

const allThirdPartyCouponTemplates = computed(() =>
  (detail.value?.benefit_templates ?? []).filter((item) => isGroupBuyingCouponTemplate(item)),
);

const thirdPartyCouponTemplates = computed(() => {
  let items = filterByKeyword(
    allThirdPartyCouponTemplates.value,
    filters.keyword,
    (item) => [
      item.name,
      item.template_no,
      item.channel_label,
      item.external_product_id,
      item.external_sku_id,
      item.legacy_store_name,
    ],
  );

  if (filters.coupon_channel !== 'all') {
    items = items.filter((item) => (item.channel_type || '') === filters.coupon_channel);
  }

  if (filters.coupon_status !== 'all') {
    items = items.filter((item) => item.status === filters.coupon_status);
  }

  return items;
});

const couponSummaryCards = computed(() => {
  const items = allThirdPartyCouponTemplates.value;
  return [
    {
      label: '全部商品',
      value: items.length,
      hint: '当前门店全部团购券商品数',
    },
    {
      label: '已启用',
      value: items.filter((item) => item.status === 'active').length,
      hint: '正在售卖或可分发的团购券',
    },
    {
      label: '草稿中',
      value: items.filter((item) => item.status === 'draft').length,
      hint: '已创建但尚未正式启用的团购券',
    },
    {
      label: '已停用',
      value: items.filter((item) => item.status === 'disabled').length,
      hint: '已下架或不可继续发放的团购券',
    },
  ];
});

const channelOverviewCards = computed(() => {
  const channels = draft.value?.third_party_group_buying.channels ?? [];
  return [
    {
      label: '已配置渠道',
      value: channels.length,
      hint: '门店下已创建的渠道商品映射配置',
    },
    {
      label: '已启用渠道',
      value: channels.filter((item) => item.enabled).length,
      hint: '允许售卖并参与核销的渠道配置',
    },
    {
      label: '自动核销',
      value: channels.filter((item) => item.verify_mode === 'auto').length,
      hint: '按自动核销模式运行的渠道数量',
    },
    {
      label: '商户结算',
      value: channels.filter((item) => item.settlement_mode === 'merchant_settlement').length,
      hint: '使用商户侧结算口径的渠道数量',
    },
  ];
});

const activeBindingLabels = computed(() =>
  (detail.value?.third_party_bindings.items ?? [])
    .filter((item) => item.binding_status === 'active')
    .map((item) => `${channelLabel(item.channel)} / ${businessTypeLabel(item.business_type)}`),
);

function createCouponForm(): CouponForm {
  return {
    id: null,
    store_id: null,
    coupon_kind: 'third_party_coupon',
    template_no: '',
    name: '',
    status: 'draft',
    channel_type: 'douyin_coupon',
    business_type: 'private_room',
    external_product_id: '',
    external_sku_id: '',
    coupon_intro: '',
    purchase_notice: '',
    usage_purpose: '',
    applicable_type: 'room_booking',
    applicable_room_type_id: 0,
    sale_amount: 0,
    deduct_minutes: 120,
    stock_total: 0,
    claim_limit_per_user: 1,
    distribution_method: 'manual',
    valid_from: '',
    valid_until: '',
    claim_valid_days: null,
    reservation_start_at: '',
    reservation_end_at: '',
    reservation_weekdays_text: '',
    reservation_daily_ranges_text: '',
    usage_time_ranges_text: '',
    deposit_free: false,
    disable_weekend: false,
    disable_holiday: false,
  };
}

function resetCouponForm(): void {
  Object.assign(couponForm, createCouponForm(), {
    store_id: filters.store_id ? Number(filters.store_id) : null,
  });
}

function parseNumberList(text: string): number[] {
  return text
    .split(',')
    .map((item) => Number(item.trim()))
    .filter((item) => Number.isFinite(item) && item > 0);
}

function parseRanges(text: string): Array<{ start: string; end: string }> {
  return text
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => {
      const normalized = line.replace(/\s+/g, ' ');
      const [start, end] = normalized.split('-').map((item) => item.trim());
      return { start: start || '', end: end || '' };
    })
    .filter((item) => item.start && item.end);
}

function rangesToText(ranges?: Array<{ start: string; end: string }>): string {
  return (ranges || []).map((item) => `${item.start} - ${item.end}`).join('\n');
}

function extractRuleText(ruleSnapshot: Record<string, unknown>, key: string): string {
  const value = ruleSnapshot[key];
  return typeof value === 'string' ? value : '';
}

function extractRuleNumber(ruleSnapshot: Record<string, unknown>, key: string): number {
  const value = Number(ruleSnapshot[key] ?? 0);
  return Number.isFinite(value) ? value : 0;
}

function extractRuleBoolean(ruleSnapshot: Record<string, unknown>, key: string): boolean {
  return Boolean(ruleSnapshot[key]);
}

function extractRuleObject(ruleSnapshot: Record<string, unknown>, key: string): Record<string, unknown> {
  const value = ruleSnapshot[key];
  return typeof value === 'object' && value !== null ? (value as Record<string, unknown>) : {};
}

function filterByKeyword<T>(
  items: T[],
  keyword: string,
  projector: (item: T) => Array<string | null | undefined>,
): T[] {
  const normalized = keyword.trim().toLowerCase();
  if (!normalized) return items;

  return items.filter((item) =>
    projector(item)
      .filter(Boolean)
      .some((field) => String(field).toLowerCase().includes(normalized)),
  );
}

function businessTypeLabel(value?: string | null): string {
  if (!value) return '-';
  return businessTypeTextMap[value] || value;
}

function cloneSettings(settings: StoreGroupBuyingSettings): StoreGroupBuyingSettings {
  return JSON.parse(JSON.stringify(settings)) as StoreGroupBuyingSettings;
}

function normalizeDraft(source: StoreGroupBuyingSettings): StoreGroupBuyingSettings {
  const cloned = cloneSettings(source);
  cloned.platform_group_buying.applicable_business_types =
    cloned.platform_group_buying.applicable_business_types ?? [];
  cloned.third_party_group_buying.channels = (cloned.third_party_group_buying.channels ?? []).map((channel) => ({
    channel: channel.channel || 'douyin_coupon',
    channel_label: channel.channel_label || channelLabel(channel.channel),
    enabled: Boolean(channel.enabled),
    binding_status: channel.binding_status || 'draft',
    external_store_id: channel.external_store_id || '',
    external_product_id: channel.external_product_id || '',
    external_sku_id: channel.external_sku_id || '',
    verify_mode: channel.verify_mode || 'manual',
    settlement_mode: channel.settlement_mode || 'channel_direct',
    remarks: channel.remarks || '',
  }));

  return cloned;
}

function channelLabel(channel?: string | null): string {
  return channelOptions.find((item) => item.value === channel)?.label || toChineseStatus(channel, channel || '-');
}

function getBindingPrimaryFieldLabel(channel?: string | null): string {
  return channel === 'meituan_coupon' ? '美团门店名称' : '抖音门店 ID';
}

function getBindingPrimaryFieldPlaceholder(channel?: string | null): string {
  return channel === 'meituan_coupon' ? '请输入美团侧门店名称' : '请输入抖音侧门店 ID';
}

function getBindingPrimaryFieldTip(channel?: string | null): string {
  return channel === 'meituan_coupon'
    ? '美团只需要填写门店名称，其余字段无需填写。'
    : '抖音只需要填写门店 ID，其余字段无需填写。';
}

function findInheritedBindingValue(channel?: string | null): string {
  if (!channel) {
    return '';
  }

  const candidates = channelBindingDraft.value.filter((item) => item.channel === channel);
  const preferred = candidates.find((item) => item.binding_status === 'active') || candidates[0];
  return preferred?.external_store_id?.trim() || '';
}

function getInheritedBindingLabel(channel?: string | null): string {
  const value = findInheritedBindingValue(channel);
  if (!value) {
    return '未继承';
  }

  return channel === 'meituan_coupon' ? `门店名称：${value}` : `门店ID：${value}`;
}

function buildGroupBuyingSettingsPayload(): StoreGroupBuyingSettings | null {
  if (!draft.value) {
    return null;
  }

  const normalized = normalizeDraft(draft.value);
  normalized.third_party_group_buying.channels = normalized.third_party_group_buying.channels.map((channel) => ({
    ...channel,
    external_store_id: findInheritedBindingValue(channel.channel),
    external_sku_id: '',
  }));

  return normalized;
}

function toBindingDraft(): StoreThirdPartyBindingPayload[] {
  const items = detail.value?.third_party_bindings.items ?? [];
  return items.map((item) => ({
    id: item.id,
    channel: item.channel,
    business_type: item.business_type || 'general',
    binding_status: item.binding_status as 'draft' | 'active' | 'paused' | 'unbound',
    external_store_id: item.external_store_id || '',
    external_shop_id: item.external_shop_id || '',
    external_org_id: item.external_org_id || '',
    payload: item.payload || {},
  }));
}

function getStatusTagType(status?: string | null): '' | 'success' | 'warning' | 'info' | 'danger' {
  switch (status) {
    case 'active':
      return 'success';
    case 'draft':
      return 'info';
    case 'paused':
      return 'warning';
    case 'disabled':
    case 'unbound':
      return 'danger';
    default:
      return '';
  }
}

function formatDateTime(value?: string | null): string {
  return value || '-';
}

function formatCurrency(value?: string | number | null): string {
  const amount = Number(value ?? 0);
  if (!Number.isFinite(amount)) {
    return '-';
  }

  return `￥${amount.toFixed(2)}`;
}

function getCouponSnapshot(item: StoreGroupBuyingOperationBenefitTemplate): Record<string, unknown> {
  return ((item as unknown as { rule_snapshot?: Record<string, unknown> }).rule_snapshot ?? {}) as Record<string, unknown>;
}

function isPlatformCouponTemplate(item: StoreGroupBuyingOperationBenefitTemplate): boolean {
  const snapshot = getCouponSnapshot(item);
  return item.benefit_type === 'coupon' && extractRuleText(snapshot, 'coupon_category') === 'platform_coupon';
}

function isGroupBuyingCouponTemplate(item: StoreGroupBuyingOperationBenefitTemplate): boolean {
  return item.benefit_type === 'third_party_coupon' || isPlatformCouponTemplate(item);
}

function getCouponKindLabel(item: StoreGroupBuyingOperationBenefitTemplate): string {
  return isPlatformCouponTemplate(item) ? '平台卡券' : '第三方团购券';
}

function getCouponChannelDisplay(item: StoreGroupBuyingOperationBenefitTemplate): string {
  if (isPlatformCouponTemplate(item)) {
    return '平台自营';
  }

  return item.channel_label || channelLabel(item.channel_type);
}

function getRoomTypeNameById(id?: number | null): string {
  if (!id) {
    return '全部房型';
  }

  const roomType = roomTypeOptions.value.find((item) => item.id === id);
  return roomType?.name || `房型 #${id}`;
}

function getCouponSaleAmount(item: StoreGroupBuyingOperationBenefitTemplate): string {
  const snapshot = getCouponSnapshot(item);
  return formatCurrency(extractRuleNumber(snapshot, 'sale_amount'));
}

function getCouponDeductMinutes(item: StoreGroupBuyingOperationBenefitTemplate): string {
  const snapshot = getCouponSnapshot(item);
  const minutes = extractRuleNumber(snapshot, 'deduct_minutes');
  return minutes > 0 ? `${minutes} 分钟` : '-';
}

function getCouponBusinessType(item: StoreGroupBuyingOperationBenefitTemplate): string {
  const snapshot = getCouponSnapshot(item);
  return businessTypeLabel(extractRuleText(snapshot, 'business_type'));
}

function getCouponDistributionMethod(item: StoreGroupBuyingOperationBenefitTemplate): string {
  const snapshot = getCouponSnapshot(item);
  const value = extractRuleText(snapshot, 'distribution_method');
  return distributionMethodOptions.find((option) => option.value === value)?.label || '-';
}

function getCouponApplicableType(item: StoreGroupBuyingOperationBenefitTemplate): string {
  const snapshot = getCouponSnapshot(item);
  const roomTypeIds = Array.isArray(snapshot.applicable_room_type_ids)
    ? (snapshot.applicable_room_type_ids as Array<number | string>)
    : [];

  if (roomTypeIds.length > 0) {
    return roomTypeIds.map((id) => getRoomTypeNameById(Number(id))).join(' / ');
  }

  return '全部房型';
}

function getCouponReservationSummary(item: StoreGroupBuyingOperationBenefitTemplate): string {
  const snapshot = getCouponSnapshot(item);
  const reservationWindow = extractRuleObject(snapshot, 'reservation_window');
  const weekdays = Array.isArray(reservationWindow.weekdays) ? reservationWindow.weekdays.join(',') : '';
  const ranges = rangesToText(
    Array.isArray(reservationWindow.daily_ranges)
      ? (reservationWindow.daily_ranges as Array<{ start: string; end: string }>)
      : [],
  );
  const parts = [weekdays ? `周 ${weekdays}` : '', ranges ? ranges.replace(/\n/g, ' / ') : ''];
  const text = parts.filter(Boolean).join(' | ');
  return text || '未设置';
}

function getCouponUsageSummary(item: StoreGroupBuyingOperationBenefitTemplate): string {
  const snapshot = getCouponSnapshot(item);
  const ranges = Array.isArray(snapshot.usage_time_ranges)
    ? rangesToText(snapshot.usage_time_ranges as Array<{ start: string; end: string }>)
    : '';
  return ranges ? ranges.replace(/\n/g, ' / ') : '不限';
}

function refreshDraftFromDetail(): void {
  if (!detail.value) {
    draft.value = null;
    channelBindingDraft.value = [];
    return;
  }

  draft.value = normalizeDraft(detail.value.group_buying_settings);
  channelBindingDraft.value = toBindingDraft();
}

async function loadStoreOptions() {
  storeLoading.value = true;
  try {
    const response = await adminStoreApi.list({ page: 1, page_size: 200 });
    storeOptions.value = response.items;
    if (!filters.store_id && response.items.length > 0) {
      filters.store_id = String(response.items[0].id);
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '门店列表加载失败');
  } finally {
    storeLoading.value = false;
  }
}

async function loadRoomTypeOptions(storeId?: number | string | null) {
  if (!storeId) {
    roomTypeOptions.value = [];
    return;
  }

  roomTypeLoading.value = true;
  try {
    const response = await adminRoomApi.roomTypes({ store_id: storeId });
    roomTypeOptions.value = response.items ?? [];
  } catch (error) {
    roomTypeOptions.value = [];
    ElMessage.error(error instanceof Error ? error.message : '门店房型加载失败');
  } finally {
    roomTypeLoading.value = false;
  }
}

async function loadDetail() {
  if (!filters.store_id) {
    detail.value = null;
    draft.value = null;
    channelBindingDraft.value = [];
    return;
  }

  loading.value = true;
  try {
    detail.value = await adminStoreGroupBuyingApi.operations(filters.store_id);
    refreshDraftFromDetail();
  } catch (error) {
    detail.value = null;
    draft.value = null;
    channelBindingDraft.value = [];
    ElMessage.error(error instanceof Error ? error.message : '团购设置加载失败');
  } finally {
    loading.value = false;
  }
}

async function saveSettings() {
  if (!filters.store_id || !draft.value) return;

  saving.value = true;
  try {
    const payload = buildGroupBuyingSettingsPayload();
    if (!payload) {
      return;
    }
    const saved = await adminStoreApi.updateGroupBuyingSettings(filters.store_id, payload);
    draft.value = normalizeDraft(saved);
    await loadDetail();
    ElMessage.success('渠道与平台团购设置已保存');
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '团购设置保存失败');
  } finally {
    saving.value = false;
  }
}

async function saveChannelBindings() {
  if (!filters.store_id) return;

  channelSaving.value = true;
  try {
    await adminStoreApi.updateThirdPartyBindings(
      filters.store_id,
      channelBindingDraft.value.map((item) => ({
        ...item,
        external_shop_id: '',
        external_org_id: '',
      })),
    );
    await loadDetail();
    ElMessage.success('第三方渠道绑定已保存');
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '第三方渠道绑定保存失败');
  } finally {
    channelSaving.value = false;
  }
}

async function importLegacyData() {
  if (!filters.store_id) return;

  importing.value = true;
  try {
    const response = await adminStoreGroupBuyingApi.importLegacy(filters.store_id);
    if (detail.value) {
      detail.value.group_buying_settings = response.group_buying_settings;
      detail.value.third_party_bindings = response.third_party_bindings;
    }
    draft.value = normalizeDraft(response.group_buying_settings);
    await loadDetail();
    ElMessage.success('本地旧库团购数据已导入');
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '旧库团购数据导入失败');
  } finally {
    importing.value = false;
  }
}

function addChannel() {
  if (!draft.value) return;

  draft.value.third_party_group_buying.channels.push({
    channel: 'douyin_coupon',
    channel_label: '抖音团购',
    enabled: true,
    binding_status: 'draft',
    external_store_id: '',
    external_product_id: '',
    external_sku_id: '',
    verify_mode: 'manual',
    settlement_mode: 'channel_direct',
    remarks: '',
  });
}

function removeChannel(index: number) {
  if (!draft.value) return;
  draft.value.third_party_group_buying.channels.splice(index, 1);
}

function handleChannelChange(channel: StoreGroupBuyingChannelSetting) {
  channel.channel_label = channelLabel(channel.channel);
}

function addBinding() {
  channelBindingDraft.value.push({
    channel: 'douyin_coupon',
    business_type: 'private_room',
    binding_status: 'draft',
    external_store_id: '',
    external_shop_id: '',
    external_org_id: '',
    payload: {},
  });
}

function handleBindingChannelChange(binding: StoreThirdPartyBindingPayload) {
  binding.external_shop_id = '';
  binding.external_org_id = '';
}

function removeBinding(index: number) {
  channelBindingDraft.value.splice(index, 1);
}

function resetFilters() {
  filters.keyword = '';
  filters.coupon_channel = 'all';
  filters.coupon_status = 'all';
  if (storeOptions.value.length > 0) {
    filters.store_id = String(storeOptions.value[0].id);
  }
  void loadDetail();
}

function openCreateCouponDialog() {
  resetCouponForm();
  void loadRoomTypeOptions(couponForm.store_id);
  couponDialogVisible.value = true;
}

function openEditCouponDialog(item: StoreGroupBuyingOperationBenefitTemplate) {
  resetCouponForm();
  const snapshot = getCouponSnapshot(item);
  const reservationWindow = extractRuleObject(snapshot, 'reservation_window');
  const thirdPartyMapping = extractRuleObject(snapshot, 'third_party_mapping');

  couponForm.id = item.id;
  couponForm.store_id = item.legacy_card_id || (filters.store_id ? Number(filters.store_id) : null);
  couponForm.coupon_kind = isPlatformCouponTemplate(item) ? 'platform_coupon' : 'third_party_coupon';
  couponForm.template_no = item.template_no;
  couponForm.name = item.name;
  couponForm.status = (item.status as BenefitTemplateStatus) || 'draft';
  couponForm.channel_type = (thirdPartyMapping.channel_type as ChannelType) || 'douyin_coupon';
  couponForm.business_type = extractRuleText(snapshot, 'business_type') || 'private_room';
  couponForm.external_product_id = (thirdPartyMapping.external_product_id as string) || item.external_product_id || '';
  couponForm.external_sku_id = (thirdPartyMapping.external_sku_id as string) || item.external_sku_id || '';
  couponForm.coupon_intro = extractRuleText(snapshot, 'coupon_intro');
  couponForm.purchase_notice = extractRuleText(snapshot, 'purchase_notice');
  couponForm.usage_purpose = extractRuleText(snapshot, 'usage_purpose');
  couponForm.applicable_type = extractRuleText(snapshot, 'applicable_type') || 'room_booking';
  couponForm.applicable_room_type_id = Array.isArray(snapshot.applicable_room_type_ids) && snapshot.applicable_room_type_ids.length > 0
    ? Number(snapshot.applicable_room_type_ids[0])
    : 0;
  couponForm.sale_amount = extractRuleNumber(snapshot, 'sale_amount');
  couponForm.deduct_minutes = extractRuleNumber(snapshot, 'deduct_minutes') || 120;
  couponForm.stock_total = item.stock_total ?? 0;
  couponForm.claim_limit_per_user = item.claim_limit_per_user ?? 1;
  couponForm.distribution_method = extractRuleText(snapshot, 'distribution_method') || 'manual';
  couponForm.valid_from = item.valid_from || '';
  couponForm.valid_until = item.valid_until || '';
  couponForm.claim_valid_days = extractRuleNumber(snapshot, 'claim_valid_days') || null;
  couponForm.reservation_start_at = (reservationWindow.start_at as string) || '';
  couponForm.reservation_end_at = (reservationWindow.end_at as string) || '';
  couponForm.reservation_weekdays_text = Array.isArray(reservationWindow.weekdays)
    ? reservationWindow.weekdays.join(', ')
    : '';
  couponForm.reservation_daily_ranges_text = rangesToText(
    Array.isArray(reservationWindow.daily_ranges)
      ? (reservationWindow.daily_ranges as Array<{ start: string; end: string }>)
      : [],
  );
  couponForm.usage_time_ranges_text = rangesToText(
    Array.isArray(snapshot.usage_time_ranges)
      ? (snapshot.usage_time_ranges as Array<{ start: string; end: string }>)
      : [],
  );
  couponForm.deposit_free = extractRuleBoolean(snapshot, 'deposit_free');
  couponForm.disable_weekend = extractRuleBoolean(snapshot, 'disable_weekend');
  couponForm.disable_holiday = extractRuleBoolean(snapshot, 'disable_holiday');

  void loadRoomTypeOptions(couponForm.store_id);
  couponDialogVisible.value = true;
}

function buildCouponPayload(): AdminBenefitTemplatePayload {
  const storeId = couponForm.store_id || (filters.store_id ? Number(filters.store_id) : null);
  const holidayPolicy = couponForm.disable_holiday ? 'exclude' : 'include';
  const isPlatform = couponForm.coupon_kind === 'platform_coupon';

  return {
    template_no: couponForm.template_no || undefined,
    benefit_type: isPlatform ? 'coupon' : 'third_party_coupon',
    name: couponForm.name,
    status: couponForm.status,
    stock_total: couponForm.stock_total,
    stock_used: 0,
    claim_limit_per_user: couponForm.claim_limit_per_user,
    valid_from: couponForm.valid_from || null,
    valid_until: couponForm.valid_until || null,
    legacy_card_id: storeId,
    rule_snapshot: {
      coupon_category: isPlatform ? 'platform_coupon' : 'third_party_coupon',
      applicable_store_ids: storeId ? [storeId] : [],
      applicable_room_type_ids: couponForm.applicable_room_type_id ? [couponForm.applicable_room_type_id] : [],
      claim_channels: isPlatform ? ['admin', 'platform_coupon'] : ['admin', couponForm.channel_type],
      usage_time_ranges: parseRanges(couponForm.usage_time_ranges_text),
      reservation_window: {
        mode: 'fixed',
        start_at: couponForm.reservation_start_at || null,
        end_at: couponForm.reservation_end_at || null,
        weekdays: parseNumberList(couponForm.reservation_weekdays_text),
        daily_ranges: parseRanges(couponForm.reservation_daily_ranges_text),
        holiday_policy: holidayPolicy,
      },
      ...(isPlatform
        ? {}
        : {
            third_party_mapping: {
              channel_type: couponForm.channel_type,
              external_product_id: couponForm.external_product_id,
              external_sku_id: couponForm.external_sku_id,
              mapped_store_ids: storeId ? [storeId] : [],
              mapped_goods_codes: [],
              settlement_mode: 'channel_direct',
            },
          }),
      business_type: couponForm.business_type,
      coupon_intro: couponForm.coupon_intro,
      purchase_notice: couponForm.purchase_notice,
      usage_purpose: couponForm.usage_purpose,
      applicable_type: couponForm.applicable_type,
      sale_amount: couponForm.sale_amount,
      deduct_minutes: couponForm.deduct_minutes,
      distribution_method: couponForm.distribution_method,
      claim_valid_days: couponForm.claim_valid_days,
      deposit_free: couponForm.deposit_free,
      disable_weekend: couponForm.disable_weekend,
      disable_holiday: couponForm.disable_holiday,
    },
  };
}

function handleCouponKindChange(value: CouponKind) {
  if (value === 'platform_coupon') {
    couponForm.channel_type = 'douyin_coupon';
    couponForm.external_product_id = '';
    couponForm.external_sku_id = '';
  }
}

async function saveCoupon() {
  if (!couponForm.name.trim()) {
    ElMessage.warning('请先填写团购券名称');
    return;
  }

  if (!couponForm.store_id && !filters.store_id) {
    ElMessage.warning('请先选择适用门店');
    return;
  }

  couponSaving.value = true;
  try {
    const payload = buildCouponPayload();
    if (couponForm.id) {
      await adminBenefitApi.update(couponForm.id, payload);
    } else {
      await adminBenefitApi.create(payload);
    }
    couponDialogVisible.value = false;
    await loadDetail();
    ElMessage.success(couponForm.id ? '第三方团购券已更新' : '第三方团购券已新增');
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '第三方团购券保存失败');
  } finally {
    couponSaving.value = false;
  }
}

watch(
  () => filters.store_id,
  (value, oldValue) => {
    if (value && value !== oldValue) {
      void loadDetail();
    }
  },
);

watch(
  () => couponForm.store_id,
  (value, oldValue) => {
    if (couponDialogVisible.value && value && value !== oldValue) {
      couponForm.applicable_room_type_id = 0;
      void loadRoomTypeOptions(value);
    }
  },
);

onMounted(async () => {
  await loadStoreOptions();
  await loadDetail();
});
</script>

<template>
  <div class="page-shell group-buying-page">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>团购设置</h2>
          <p>参考抖音来客的商品管理流程，把门店团购配置拆成“渠道设置”和“团购券商品管理”两个主流程，方便按经营动作逐步完成。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="loadDetail">刷新当前页面</el-button>
        </div>
      </div>

      <div class="content-panel filter-panel">
        <el-form inline class="filter-form">
          <el-form-item label="门店">
            <el-select
              v-model="filters.store_id"
              filterable
              clearable
              placeholder="请选择门店"
              style="width: 280px"
              :loading="storeLoading"
            >
              <el-option v-for="store in storeOptions" :key="store.id" :label="store.name" :value="String(store.id)" />
            </el-select>
          </el-form-item>
          <el-form-item label="团购检索">
            <el-input
              v-model="filters.keyword"
              placeholder="输入商品名称、团购 ID、SKU ID"
              clearable
              style="width: 280px"
            />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :icon="Search" @click="loadDetail">查询</el-button>
            <el-button @click="resetFilters">重置</el-button>
          </el-form-item>
          <el-form-item class="filter-form__actions">
            <el-button :icon="Download" :loading="importing" @click="importLegacyData">导入旧库团购数据</el-button>
            <el-button type="primary" :loading="saving" @click="saveSettings">保存门店团购设置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div v-loading="loading" class="page-content-stack">
        <template v-if="detail && draft">
          <div class="content-panel hero-panel">
            <div class="hero-main">
              <div class="hero-copy">
                <span class="hero-eyebrow">团购经营配置中心</span>
                <h3>{{ detail.store.name }}</h3>
                <p>建议操作顺序：先确认门店团购开关，再完成第三方渠道授权与绑定，最后维护团购券商品和预约规则。</p>
                <div class="hero-tags">
                  <el-tag effect="light">门店状态：{{ detail.store.status_text }}</el-tag>
                  <el-tag effect="light" type="success">营业状态：{{ detail.store.open_status_text }}</el-tag>
                  <el-tag effect="light" :type="draft.platform_group_buying.enabled ? 'success' : 'info'">
                    平台团购：{{ draft.platform_group_buying.enabled ? '已启用' : '未启用' }}
                  </el-tag>
                  <el-tag effect="light" :type="draft.third_party_group_buying.enabled ? 'success' : 'warning'">
                    第三方团购：{{ draft.third_party_group_buying.enabled ? '已启用' : '未启用' }}
                  </el-tag>
                </div>
              </div>

              <div class="hero-actions">
                <el-button :icon="RefreshRight" @click="loadDetail">刷新当前门店</el-button>
                <el-button type="primary" :loading="saving" @click="saveSettings">保存渠道与平台配置</el-button>
              </div>
            </div>

            <div class="summary-grid hero-summary-grid">
              <article v-for="card in summaryCards" :key="card.label" class="summary-card">
                <span>{{ card.label }}</span>
                <strong>{{ card.value }}</strong>
                <small>{{ card.hint }}</small>
              </article>
            </div>
          </div>

          <div class="content-panel store-overview-panel">
            <div class="panel-heading">
              <div>
                <h3>当前门店团购概况</h3>
                <p>这一段帮助运营先看清门店当前的团购承接状态，再继续做渠道和商品配置。</p>
              </div>
            </div>

            <div class="detail-grid detail-grid--4">
              <div>
                <span>当前门店</span>
                <strong>{{ selectedStore?.name || '-' }}</strong>
              </div>
              <div>
                <span>营业状态</span>
                <strong>{{ detail.store.open_status_text }}</strong>
              </div>
              <div>
                <span>已配置渠道</span>
                <strong>{{ draft.third_party_group_buying.channels.length }}</strong>
              </div>
              <div>
                <span>已启用渠道</span>
                <strong>{{ channelOverviewCards[1].value }}</strong>
              </div>
              <div>
                <span>有效授权</span>
                <strong>{{ detail.third_party_bindings.active_binding_count }}</strong>
              </div>
              <div>
                <span>团购券商品</span>
                <strong>{{ allThirdPartyCouponTemplates.length }}</strong>
              </div>
              <div>
                <span>卡券订单</span>
                <strong>{{ detail.summary.benefit_order_total }}</strong>
              </div>
              <div>
                <span>门店主业态</span>
                <strong>{{ businessTypeLabel(selectedStore?.primary_business_type) }}</strong>
              </div>
            </div>

            <div class="overview-notes">
              <span class="overview-notes__label">已生效授权：</span>
              <div v-if="activeBindingLabels.length" class="note-pill-list">
                <span v-for="item in activeBindingLabels" :key="item" class="note-pill">{{ item }}</span>
              </div>
              <span v-else class="overview-notes__empty">当前还没有可用的第三方渠道授权，建议先完成绑定。</span>
            </div>
          </div>

          <el-tabs v-model="activeTab" class="content-panel">
            <el-tab-pane label="团购渠道设置" name="channel-settings">
              <div class="page-content-stack">
                <div class="flow-strip">
                  <div class="flow-step">
                    <span class="flow-step__index">1</span>
                    <div>
                      <strong>选择门店</strong>
                      <small>确定当前要操作的门店</small>
                    </div>
                  </div>
                  <div class="flow-step">
                    <span class="flow-step__index">2</span>
                    <div>
                      <strong>开启渠道</strong>
                      <small>配置第三方团购总体开关</small>
                    </div>
                  </div>
                  <div class="flow-step">
                    <span class="flow-step__index">3</span>
                    <div>
                      <strong>完成授权绑定</strong>
                      <small>维护门店与第三方平台映射</small>
                    </div>
                  </div>
                  <div class="flow-step">
                    <span class="flow-step__index">4</span>
                    <div>
                      <strong>配置商品映射</strong>
                      <small>维护渠道商品、核销与结算方式</small>
                    </div>
                  </div>
                </div>

                <div class="two-column-grid equal-grid">
                  <section class="content-panel nested-panel compact-panel">
                    <div class="panel-heading">
                      <div>
                        <h3>第三方渠道总开关</h3>
                        <p>先控制门店级别的第三方团购总开关、库存同步和核销回写策略。</p>
                      </div>
                    </div>

                    <div class="switch-grid compact-switch-grid">
                      <label><span>启用第三方团购</span><el-switch v-model="draft.third_party_group_buying.enabled" /></label>
                      <label><span>自动同步库存</span><el-switch v-model="draft.third_party_group_buying.auto_sync_inventory" /></label>
                      <label><span>自动回写核销</span><el-switch v-model="draft.third_party_group_buying.auto_sync_writeoff" /></label>
                    </div>

                    <div class="mini-summary-grid">
                      <article v-for="card in channelOverviewCards" :key="card.label" class="mini-summary-card">
                        <span>{{ card.label }}</span>
                        <strong>{{ card.value }}</strong>
                        <small>{{ card.hint }}</small>
                      </article>
                    </div>
                  </section>

                  <section class="content-panel nested-panel compact-panel">
                    <div class="panel-heading">
                      <div>
                        <h3>平台团购基础能力</h3>
                        <p>维护平台团购的展示信息、适用业态和可用能力，给后续商品售卖提供统一基础。</p>
                      </div>
                      <div class="section-actions">
                        <el-button type="primary" size="small" :loading="saving" @click="saveSettings">保存基础配置</el-button>
                      </div>
                    </div>

                    <div class="two-column-grid">
                      <el-form label-width="96px" class="stack-form">
                        <el-form-item label="启用状态">
                          <el-switch v-model="draft.platform_group_buying.enabled" />
                        </el-form-item>
                        <el-form-item label="售卖状态">
                          <el-select v-model="draft.platform_group_buying.sale_status">
                            <el-option v-for="item in saleStatusOptions" :key="item.value" :label="item.label" :value="item.value" />
                          </el-select>
                        </el-form-item>
                        <el-form-item label="展示名称">
                          <el-input v-model="draft.platform_group_buying.display_name" placeholder="例如：平台精选团购" />
                        </el-form-item>
                        <el-form-item label="商品标题">
                          <el-input v-model="draft.platform_group_buying.product_title" placeholder="例如：小房 2 小时聚会套餐" />
                        </el-form-item>
                        <el-form-item label="适用业态">
                          <el-select
                            v-model="draft.platform_group_buying.applicable_business_types"
                            multiple
                            collapse-tags
                            collapse-tags-tooltip
                          >
                            <el-option v-for="item in businessTypeOptions" :key="item.value" :label="item.label" :value="item.value" />
                          </el-select>
                        </el-form-item>
                      </el-form>

                      <div class="capability-list">
                        <label><span>支持预约下单</span><el-switch v-model="draft.platform_group_buying.support_reservation" /></label>
                        <label><span>支持到店开台</span><el-switch v-model="draft.platform_group_buying.support_walk_in" /></label>
                        <label><span>支持续时</span><el-switch v-model="draft.platform_group_buying.support_renewal" /></label>
                        <label><span>支持退款同步</span><el-switch v-model="draft.platform_group_buying.support_refund_sync" /></label>
                      </div>
                    </div>

                    <el-form label-width="96px" class="stack-form">
                      <el-form-item label="预约说明">
                        <el-input
                          v-model="draft.platform_group_buying.booking_notice"
                          type="textarea"
                          :rows="3"
                          placeholder="填写预约说明、适用规则、退款说明等"
                        />
                      </el-form-item>
                    </el-form>
                  </section>
                </div>

                <section class="content-panel nested-panel">
                  <div class="panel-heading">
                    <div>
                      <h3>第三方渠道绑定授权</h3>
                      <p>先维护门店与第三方平台的真实绑定关系，包括第三方门店、店铺、组织以及授权状态。</p>
                    </div>
                    <div class="section-actions">
                      <el-button size="small" type="primary" :icon="CirclePlus" @click="addBinding">新增绑定</el-button>
                      <el-button size="small" type="primary" :loading="channelSaving" @click="saveChannelBindings">保存绑定</el-button>
                    </div>
                  </div>

                  <el-table :data="channelBindingDraft" size="small" border>
                    <el-table-column label="团购渠道" min-width="140">
                      <template #default="{ row }">
                        <el-select v-model="row.channel" @change="handleBindingChannelChange(row)">
                          <el-option v-for="item in channelOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="适用业态" min-width="140">
                      <template #default="{ row }">
                        <el-select v-model="row.business_type">
                          <el-option v-for="item in businessTypeOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="授权状态" min-width="120">
                      <template #default="{ row }">
                        <el-select v-model="row.binding_status">
                          <el-option v-for="item in bindingStatusOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="绑定信息" min-width="280">
                      <template #default="{ row }">
                        <div class="binding-field-cell">
                          <span class="binding-field-cell__label">{{ getBindingPrimaryFieldLabel(row.channel) }}</span>
                          <el-input v-model="row.external_store_id" :placeholder="getBindingPrimaryFieldPlaceholder(row.channel)" />
                          <small>{{ getBindingPrimaryFieldTip(row.channel) }}</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="操作" width="88">
                      <template #default="{ $index }">
                        <el-button text type="danger" :icon="Delete" @click="removeBinding($index)">删除</el-button>
                      </template>
                    </el-table-column>
                  </el-table>
                </section>

                <section class="content-panel nested-panel">
                  <div class="panel-heading">
                    <div>
                      <h3>第三方渠道商品映射</h3>
                      <p>完成授权后，只维护渠道商品 ID、核销模式和结算模式。门店信息直接继承上面的渠道授权绑定，不再重复填写。</p>
                    </div>
                    <div class="section-actions">
                      <el-button size="small" type="primary" :icon="CirclePlus" @click="addChannel">新增渠道配置</el-button>
                      <el-button size="small" type="primary" :loading="saving" @click="saveSettings">保存渠道映射</el-button>
                    </div>
                  </div>

                  <el-table :data="draft.third_party_group_buying.channels" size="small" border>
                    <el-table-column label="渠道" min-width="140">
                      <template #default="{ row }">
                        <el-select v-model="row.channel" @change="handleChannelChange(row)">
                          <el-option v-for="item in channelOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="启用" width="80">
                      <template #default="{ row }"><el-switch v-model="row.enabled" /></template>
                    </el-table-column>
                    <el-table-column label="绑定状态" min-width="120">
                      <template #default="{ row }">
                        <el-select v-model="row.binding_status">
                          <el-option v-for="item in bindingStatusOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="继承授权门店" min-width="180">
                      <template #default="{ row }">
                        <div class="inherit-cell">
                          <strong>{{ getInheritedBindingLabel(row.channel) }}</strong>
                          <small>自动继承渠道授权绑定</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="团购商品 ID" min-width="160">
                      <template #default="{ row }"><el-input v-model="row.external_product_id" /></template>
                    </el-table-column>
                    <el-table-column label="核销模式" min-width="120">
                      <template #default="{ row }">
                        <el-select v-model="row.verify_mode">
                          <el-option v-for="item in verifyModeOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="结算模式" min-width="120">
                      <template #default="{ row }">
                        <el-select v-model="row.settlement_mode">
                          <el-option v-for="item in settlementModeOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="备注" min-width="180">
                      <template #default="{ row }"><el-input v-model="row.remarks" placeholder="填写渠道说明或注意事项" /></template>
                    </el-table-column>
                    <el-table-column label="操作" width="88" fixed="right">
                      <template #default="{ $index }">
                        <el-button text type="danger" :icon="Delete" @click="removeChannel($index)">删除</el-button>
                      </template>
                    </el-table-column>
                  </el-table>
                </section>
              </div>
            </el-tab-pane>

            <el-tab-pane label="团购券列表" name="coupon-list">
              <div class="page-content-stack">
                <section class="content-panel nested-panel">
                  <div class="panel-heading">
                    <div>
                      <h3>团购券商品管理</h3>
                      <p>这里按抖音来客的商品管理思路组织，先看商品状态，再维护券信息、售卖规则和预约可用规则。</p>
                    </div>
                    <div class="section-actions">
                      <el-button size="small" type="primary" :icon="CirclePlus" @click="openCreateCouponDialog">创建团购券</el-button>
                    </div>
                  </div>

                  <div class="coupon-overview-grid">
                    <article v-for="card in couponSummaryCards" :key="card.label" class="mini-summary-card">
                      <span>{{ card.label }}</span>
                      <strong>{{ card.value }}</strong>
                      <small>{{ card.hint }}</small>
                    </article>
                  </div>

                  <div class="coupon-toolbar">
                    <div class="coupon-toolbar__filters">
                      <el-input
                        v-model="filters.keyword"
                        clearable
                        placeholder="搜索商品名称、券编号、团购 ID、SKU ID"
                        style="width: 320px"
                      />
                      <el-select v-model="filters.coupon_channel" style="width: 160px">
                        <el-option label="全部渠道" value="all" />
                        <el-option v-for="item in channelOptions" :key="item.value" :label="item.label" :value="item.value" />
                      </el-select>
                      <el-select v-model="filters.coupon_status" style="width: 160px">
                        <el-option label="全部状态" value="all" />
                        <el-option v-for="item in couponStatusOptions" :key="item.value" :label="item.label" :value="item.value" />
                      </el-select>
                    </div>
                    <div class="coupon-toolbar__meta">
                      当前共展示 <strong>{{ thirdPartyCouponTemplates.length }}</strong> 张团购券
                    </div>
                  </div>

                  <el-table :data="thirdPartyCouponTemplates" border stripe>
                    <el-table-column label="商品信息" min-width="280">
                      <template #default="{ row }">
                        <div class="table-main-cell">
                          <strong>{{ row.name }}</strong>
                          <span>券编号：{{ row.template_no }}</span>
                          <small>{{ getCouponSnapshot(row).coupon_intro || '未填写商品简介' }}</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="券类型 / 渠道" min-width="220">
                      <template #default="{ row }">
                        <div class="table-main-cell">
                          <el-tag
                            size="small"
                            effect="light"
                            :type="isPlatformCouponTemplate(row) ? 'info' : row.channel_type === 'douyin_coupon' ? 'success' : 'warning'"
                          >
                            {{ getCouponKindLabel(row) }}
                          </el-tag>
                          <span>渠道：{{ getCouponChannelDisplay(row) }}</span>
                          <small v-if="!isPlatformCouponTemplate(row)">团购 ID：{{ row.external_product_id || '-' }}</small>
                          <small v-else>平台自营卡券，无第三方商品映射</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="售卖规则" min-width="190">
                      <template #default="{ row }">
                        <div class="table-main-cell">
                          <strong>{{ getCouponSaleAmount(row) }}</strong>
                          <span>抵扣时长：{{ getCouponDeductMinutes(row) }}</span>
                          <small>发放方式：{{ getCouponDistributionMethod(row) }}</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="适用范围" min-width="180">
                      <template #default="{ row }">
                        <div class="table-main-cell">
                          <strong>{{ row.legacy_store_name || detail.store.name }}</strong>
                          <span>业态：{{ getCouponBusinessType(row) }}</span>
                          <small>适用类型：{{ getCouponApplicableType(row) }}</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="状态与有效期" min-width="190">
                      <template #default="{ row }">
                        <div class="table-main-cell">
                          <el-tag size="small" effect="light" :type="getStatusTagType(row.status)">{{ row.status_text }}</el-tag>
                          <span>开始：{{ formatDateTime(row.valid_from) }}</span>
                          <small>结束：{{ formatDateTime(row.valid_until) }}</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="库存与限领" min-width="160">
                      <template #default="{ row }">
                        <div class="table-main-cell">
                          <strong>{{ row.stock_used }} / {{ row.stock_total }}</strong>
                          <span>每人限领：{{ row.claim_limit_per_user }}</span>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="预约 / 使用规则" min-width="220">
                      <template #default="{ row }">
                        <div class="table-main-cell">
                          <span>预约：{{ getCouponReservationSummary(row) }}</span>
                          <small>使用：{{ getCouponUsageSummary(row) }}</small>
                        </div>
                      </template>
                    </el-table-column>
                    <el-table-column label="操作" width="100" fixed="right">
                      <template #default="{ row }">
                        <el-button text type="primary" :icon="EditPen" @click="openEditCouponDialog(row)">编辑</el-button>
                      </template>
                    </el-table-column>
                  </el-table>
                </section>
              </div>
            </el-tab-pane>
          </el-tabs>
        </template>

        <div v-else class="content-panel empty-panel">
          <el-empty description="请选择门店后查看团购设置" />
        </div>
      </div>
    </section>

    <el-dialog
      v-model="couponDialogVisible"
      :title="couponForm.id ? '编辑第三方团购券' : '创建第三方团购券'"
      width="1180px"
      destroy-on-close
    >
      <div class="dialog-flow">
        <span>1 基础信息</span>
        <span>2 渠道映射</span>
        <span>3 售卖规则</span>
        <span>4 预约与使用规则</span>
        <span>5 补充限制</span>
      </div>

      <el-form label-width="120px" class="coupon-form">
        <div class="dialog-section">
          <div class="dialog-section__heading">
            <h3>1. 基础信息</h3>
            <p>先明确这张团购券适用于哪个门店、哪个业态，以及商品的基础名称和状态。</p>
          </div>
          <div class="dialog-grid dialog-grid--3">
            <el-form-item label="适用门店">
              <el-select v-model="couponForm.store_id" placeholder="请选择门店" filterable>
                <el-option v-for="store in storeOptions" :key="store.id" :label="store.name" :value="store.id" />
              </el-select>
            </el-form-item>
            <el-form-item label="团购券类型">
              <el-select v-model="couponForm.coupon_kind" @change="handleCouponKindChange">
                <el-option v-for="item in couponKindOptions" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
            <el-form-item label="适用业态">
              <el-select v-model="couponForm.business_type">
                <el-option v-for="item in businessTypeOptions" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
            <el-form-item label="券状态">
              <el-select v-model="couponForm.status">
                <el-option v-for="item in couponStatusOptions" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
            <el-form-item label="券名称">
              <el-input v-model="couponForm.name" placeholder="例如：小房 2 小时团购券" />
            </el-form-item>
            <el-form-item label="券编号">
              <el-input v-model="couponForm.template_no" placeholder="不填则自动生成" />
            </el-form-item>
            <el-form-item label="适用类型">
              <el-select v-model="couponForm.applicable_room_type_id" placeholder="请选择适用房型" :loading="roomTypeLoading">
                <el-option v-for="item in roomTypeSelectOptions" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
          </div>
        </div>

        <div class="dialog-section">
          <div class="dialog-section__heading">
            <h3>2. 渠道映射</h3>
            <p>{{ isPlatformCoupon ? '平台卡券属于平台自营卡券，无需维护第三方平台商品映射。' : '填写这张券和第三方平台商品的对应关系，方便后续售卖、核销和订单识别。' }}</p>
          </div>
          <div class="dialog-grid dialog-grid--3">
            <el-form-item v-if="!isPlatformCoupon" label="团购渠道">
              <el-select v-model="couponForm.channel_type">
                <el-option v-for="item in channelOptions" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
            <el-form-item v-if="!isPlatformCoupon" label="团购 ID">
              <el-input v-model="couponForm.external_product_id" placeholder="填写抖音 / 美团团购 ID" />
            </el-form-item>
            <el-form-item v-if="!isPlatformCoupon" label="团购 SKU ID">
              <el-input v-model="couponForm.external_sku_id" placeholder="选填，填写对应 SKU ID" />
            </el-form-item>
            <div v-else class="dialog-note dialog-grid__full">
              平台卡券走平台自营流程，不对接抖音 / 美团商品 ID。
            </div>
            <el-form-item label="券用途">
              <el-input v-model="couponForm.usage_purpose" placeholder="例如：开台预约、套餐兑换" />
            </el-form-item>
            <el-form-item label="卡券介绍" class="dialog-grid__full">
              <el-input v-model="couponForm.coupon_intro" type="textarea" :rows="3" placeholder="填写给运营和用户看的商品简介" />
            </el-form-item>
            <el-form-item label="购买须知" class="dialog-grid__full">
              <el-input v-model="couponForm.purchase_notice" type="textarea" :rows="3" placeholder="填写使用须知、退款说明、预约说明等" />
            </el-form-item>
          </div>
        </div>

        <div class="dialog-section">
          <div class="dialog-section__heading">
            <h3>3. 售卖规则</h3>
            <p>定义售价、抵扣时长、库存和限领规则，让这张券可以按统一口径售卖。</p>
          </div>
          <div class="dialog-grid dialog-grid--2">
            <el-form-item label="售卖金额">
              <el-input-number v-model="couponForm.sale_amount" :min="0" :precision="2" controls-position="right" />
            </el-form-item>
            <el-form-item label="抵扣时间(分钟)">
              <el-input-number v-model="couponForm.deduct_minutes" :min="0" controls-position="right" />
            </el-form-item>
            <el-form-item label="发放数量">
              <el-input-number v-model="couponForm.stock_total" :min="0" controls-position="right" />
            </el-form-item>
            <el-form-item label="每人限领">
              <el-input-number v-model="couponForm.claim_limit_per_user" :min="0" controls-position="right" />
            </el-form-item>
            <el-form-item label="发放方式">
              <el-select v-model="couponForm.distribution_method">
                <el-option v-for="item in distributionMethodOptions" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
          </div>
        </div>

        <div class="dialog-section">
          <div class="dialog-section__heading">
            <h3>4. 预约与使用规则</h3>
            <p>这里对应团购券能预约哪些日期和时间段，也是实际成交和核销前最关键的限制配置。</p>
          </div>
          <div class="dialog-grid dialog-grid--2">
            <el-form-item label="卡券有效期开始">
              <el-date-picker v-model="couponForm.valid_from" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
            </el-form-item>
            <el-form-item label="卡券有效期结束">
              <el-date-picker v-model="couponForm.valid_until" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
            </el-form-item>
            <el-form-item label="领取后有效期(天)">
              <el-input-number v-model="couponForm.claim_valid_days" :min="0" controls-position="right" />
            </el-form-item>
            <el-form-item label="预约开始时间">
              <el-date-picker v-model="couponForm.reservation_start_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
            </el-form-item>
            <el-form-item label="预约结束时间">
              <el-date-picker v-model="couponForm.reservation_end_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
            </el-form-item>
            <el-form-item label="可预约星期">
              <el-input v-model="couponForm.reservation_weekdays_text" placeholder="例如：1,2,3,4,5" />
            </el-form-item>
            <el-form-item label="预约时间段">
              <el-input
                v-model="couponForm.reservation_daily_ranges_text"
                type="textarea"
                :rows="4"
                placeholder="每行一个时间段，例如：&#10;09:00 - 12:00&#10;14:00 - 18:00"
              />
            </el-form-item>
            <el-form-item label="使用时间段">
              <el-input
                v-model="couponForm.usage_time_ranges_text"
                type="textarea"
                :rows="4"
                placeholder="每行一个时间段，例如：&#10;09:00 - 12:00&#10;18:00 - 22:00"
              />
            </el-form-item>
          </div>
        </div>

        <div class="dialog-section">
          <div class="dialog-section__heading">
            <h3>5. 补充限制</h3>
            <p>最后补充押金、周末和节假日等限制条件，保证团购券的使用边界清晰。</p>
          </div>
          <div class="switch-grid">
            <label><span>是否免押金</span><el-switch v-model="couponForm.deposit_free" /></label>
            <label><span>周末不可用</span><el-switch v-model="couponForm.disable_weekend" /></label>
            <label><span>节假日不可用</span><el-switch v-model="couponForm.disable_holiday" /></label>
          </div>
        </div>
      </el-form>

      <template #footer>
        <el-button @click="couponDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="couponSaving" @click="saveCoupon">保存团购券</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.filter-form__actions {
  margin-left: auto;
}

.page-content-stack {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.summary-grid,
.two-column-grid,
.detail-grid,
.dialog-grid,
.coupon-overview-grid,
.mini-summary-grid {
  display: grid;
  gap: 16px;
}

.summary-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.hero-summary-grid {
  margin-top: 20px;
}

.two-column-grid,
.dialog-grid--2 {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.dialog-grid--3 {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.coupon-overview-grid,
.mini-summary-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.hero-panel {
  padding: 24px;
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
  border: 1px solid #dbe7ff;
}

.hero-main {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 24px;
}

.hero-copy h3 {
  margin: 8px 0 10px;
  font-size: 24px;
  color: #0f172a;
}

.hero-copy p {
  max-width: 720px;
  margin: 0;
  color: #475569;
  line-height: 1.7;
}

.hero-eyebrow {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 999px;
  background: #e0e7ff;
  color: #3730a3;
  font-size: 12px;
  font-weight: 600;
}

.hero-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 14px;
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 10px;
}

.summary-card,
.mini-summary-card {
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.summary-card span,
.mini-summary-card span {
  color: #64748b;
  font-size: 12px;
}

.summary-card strong,
.mini-summary-card strong {
  display: block;
  margin-top: 8px;
  color: #0f172a;
  font-size: 24px;
}

.mini-summary-card strong {
  font-size: 20px;
}

.summary-card small,
.mini-summary-card small {
  display: block;
  margin-top: 8px;
  color: #94a3b8;
  font-size: 12px;
  line-height: 1.6;
}

.detail-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.detail-grid div {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 12px 14px;
  border-radius: 8px;
  background: #f8fafc;
}

.detail-grid span {
  color: #64748b;
  font-size: 12px;
}

.detail-grid strong {
  color: #111827;
  font-size: 14px;
}

.store-overview-panel {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.overview-notes {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  flex-wrap: wrap;
  padding-top: 4px;
}

.overview-notes__label {
  color: #475569;
  font-size: 13px;
  line-height: 32px;
}

.overview-notes__empty {
  color: #94a3b8;
  font-size: 13px;
  line-height: 32px;
}

.note-pill-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.note-pill {
  display: inline-flex;
  align-items: center;
  min-height: 32px;
  padding: 0 12px;
  border-radius: 999px;
  background: #eff6ff;
  color: #1d4ed8;
  font-size: 12px;
}

.flow-strip {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.flow-step {
  display: flex;
  gap: 12px;
  padding: 14px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #ffffff;
}

.flow-step__index {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border-radius: 999px;
  background: #dbeafe;
  color: #1d4ed8;
  font-size: 13px;
  font-weight: 700;
  flex: 0 0 auto;
}

.flow-step strong {
  display: block;
  color: #0f172a;
  font-size: 14px;
}

.flow-step small {
  display: block;
  margin-top: 4px;
  color: #64748b;
  line-height: 1.5;
}

.stack-form {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.switch-grid,
.capability-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.switch-grid label,
.capability-list label {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border-radius: 8px;
  background: #f8fafc;
}

.switch-grid span,
.capability-list span {
  color: #374151;
  font-size: 13px;
}

.compact-switch-grid {
  margin-top: 4px;
}

.nested-panel {
  border: 1px solid #eef2f7;
  background: #fff;
}

.compact-panel {
  height: 100%;
}

.equal-grid {
  align-items: stretch;
}

.coupon-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 8px;
}

.coupon-toolbar__filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.coupon-toolbar__meta {
  color: #64748b;
  font-size: 13px;
}

.coupon-toolbar__meta strong {
  color: #0f172a;
}

.table-main-cell {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.table-main-cell strong {
  color: #0f172a;
  font-size: 14px;
  line-height: 1.5;
}

.table-main-cell span {
  color: #475569;
  font-size: 12px;
  line-height: 1.5;
}

.table-main-cell small {
  color: #94a3b8;
  font-size: 12px;
  line-height: 1.6;
}

.binding-field-cell {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.binding-field-cell__label {
  color: #334155;
  font-size: 12px;
  font-weight: 600;
}

.binding-field-cell small {
  color: #94a3b8;
  font-size: 12px;
  line-height: 1.5;
}

.dialog-note {
  padding: 12px 14px;
  border-radius: 8px;
  background: #f8fafc;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.inherit-cell {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.inherit-cell strong {
  color: #0f172a;
  font-size: 13px;
  line-height: 1.5;
}

.inherit-cell small {
  color: #94a3b8;
  font-size: 12px;
  line-height: 1.5;
}

.empty-panel {
  min-height: 220px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.dialog-flow {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 16px;
}

.dialog-flow span {
  display: inline-flex;
  align-items: center;
  min-height: 30px;
  padding: 0 12px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #334155;
  font-size: 12px;
}

.coupon-form :deep(.el-select),
.coupon-form :deep(.el-date-editor),
.coupon-form :deep(.el-input-number) {
  width: 100%;
}

.dialog-section {
  margin-bottom: 20px;
  padding: 16px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.dialog-section__heading {
  margin-bottom: 16px;
}

.dialog-section__heading h3 {
  margin: 0 0 8px;
  color: #111827;
  font-size: 16px;
}

.dialog-section__heading p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.dialog-grid__full {
  grid-column: 1 / -1;
}

@media (max-width: 1440px) {
  .summary-grid,
  .coupon-overview-grid,
  .mini-summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .detail-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .flow-strip {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 1280px) {
  .dialog-grid--3,
  .hero-main {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 1100px) {
  .hero-main,
  .two-column-grid,
  .dialog-grid,
  .switch-grid,
  .capability-list {
    display: grid;
    grid-template-columns: 1fr;
  }

  .hero-actions {
    justify-content: flex-start;
  }
}

@media (max-width: 960px) {
  .summary-grid,
  .detail-grid,
  .dialog-grid--3,
  .coupon-overview-grid,
  .mini-summary-grid,
  .flow-strip {
    grid-template-columns: 1fr;
  }

  .filter-form__actions {
    margin-left: 0;
  }
}
</style>
