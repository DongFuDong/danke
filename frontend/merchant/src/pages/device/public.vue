<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onLoad, onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import DeviceActionPanel from '@/components/DeviceActionPanel.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { deviceApi, type Store } from '@/api';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useDeviceStateStore } from '@/stores';
import type { DeviceActionItem, DeviceBindingCard } from '@/types';
import { readNullableString, stringifyId } from '@/utils/formatters';
import { readH5QueryValue } from '@/utils/h5Query';
import { navigateTo, showToast } from '@/utils/navigation';

interface SelectOption {
  label: string;
  value: string;
}

const deviceStore = useDeviceStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();

const saving = ref(false);
const selectedDeviceId = ref('');
const deviceTypeOptions = ref<SelectOption[]>([]);
const pageError = ref('');
const routeFocus = ref('');

const form = reactive({
  id: '',
  name: '',
  lock_no: '',
  status: '1',
  is_pub: '1',
  type: '',
  type_label: '',
  lock_type: '1',
  lock_sn: '',
  is_ai: '1',
  led_is_bluetooth: '0',
  ktbl_prd_id: '',
  ktbl_dev_name: '',
  is_ktbl_only: '0',
  ktbl_type: '1',
  access_qr: '',
});

const statusOptions: SelectOption[] = [
  { label: '正常', value: '1' },
  { label: '禁用', value: '0' },
  { label: '故障', value: '2' },
];

const yesNoOptions: SelectOption[] = [
  { label: '是', value: '1' },
  { label: '否', value: '0' },
];

const lockTypeOptions: SelectOption[] = [
  { label: '顶配版', value: '1' },
  { label: '高级版', value: '2' },
  { label: 'K12 盒子', value: '3' },
  { label: '棋牌盒子', value: '4' },
];

const ktblTypeOptions: SelectOption[] = [
  { label: '空调', value: '1' },
  { label: '新风', value: '2' },
];

const canEdit = computed(() =>
  hasActionPermission('device.public.update')
  || hasActionPermission('device.public.operate')
  || hasActionPermission('merchant.super'),
);

function pickValue(record: Record<string, unknown>, keys: string[], fallback = ''): string {
  for (const key of keys) {
    const value = record[key];
    if (value === null || value === undefined) {
      continue;
    }
    if (typeof value === 'boolean') {
      return value ? '1' : '0';
    }
    if (typeof value === 'number' && Number.isFinite(value)) {
      return String(value);
    }
    if (typeof value === 'string' && value.trim() !== '') {
      return value.trim();
    }
  }
  return fallback;
}

function isAccessDevice(item: DeviceBindingCard): boolean {
  const text = `${item.deviceTypeText} ${item.name}`.toLowerCase();
  return text.includes('门') || text.includes('柜') || text.includes('access') || text.includes('door');
}

function isVideoDevice(item: DeviceBindingCard): boolean {
  const text = `${item.deviceTypeText} ${item.name}`.toLowerCase();
  return text.includes('监控') || text.includes('摄像') || text.includes('monitor') || text.includes('video');
}

function updateTypeLabel(): void {
  const activeOption = deviceTypeOptions.value.find((item) => item.value === form.type);
  form.type_label = activeOption?.label || form.type_label || '';
}

function resetForm(): void {
  form.id = '';
  form.name = '';
  form.lock_no = '';
  form.status = '1';
  form.is_pub = '1';
  form.type = '';
  form.type_label = '';
  form.lock_type = '1';
  form.lock_sn = '';
  form.is_ai = '1';
  form.led_is_bluetooth = '0';
  form.ktbl_prd_id = '';
  form.ktbl_dev_name = '';
  form.is_ktbl_only = '0';
  form.ktbl_type = '1';
  form.access_qr = '';
}

function applyPublicDetail(detail: Record<string, unknown>): void {
  form.id = pickValue(detail, ['id', 'device_id', 'deviceId'], form.id);
  form.name = pickValue(detail, ['name', 'device_name'], form.name);
  form.lock_no = pickValue(detail, ['lockNo', 'lock_no', 'device_no'], '');
  form.status = pickValue(detail, ['status'], '1');
  form.is_pub = pickValue(detail, ['isPub', 'is_pub'], '1');
  form.type = pickValue(detail, ['type'], '');
  form.type_label = pickValue(detail, ['typeS', 'type_name', 'device_type_name'], '');
  form.lock_type = pickValue(detail, ['lockType', 'lock_type'], '1');
  form.lock_sn = pickValue(detail, ['lockSn', 'lock_sn'], '');
  form.is_ai = pickValue(detail, ['isAi', 'is_ai'], '1');
  form.led_is_bluetooth = pickValue(detail, ['ledIsBluetooth', 'led_is_bluetooth'], '0');
  form.ktbl_prd_id = pickValue(detail, ['ktblPrdId', 'ktbl_prd_id'], '');
  form.ktbl_dev_name = pickValue(detail, ['ktblDevName', 'ktbl_dev_name'], '');
  form.is_ktbl_only = pickValue(detail, ['isKtblOnly', 'is_ktbl_only'], '0');
  form.ktbl_type = pickValue(detail, ['ktblType', 'ktbl_type'], '1');
  form.access_qr = pickValue(detail, ['accessQr', 'access_qr'], '');
  updateTypeLabel();
}

const publicDeviceCards = computed(() =>
  deviceStore.deviceCards
    .filter((item) => !isAccessDevice(item) && !isVideoDevice(item))
    .filter((item) => {
      if (!routeFocus.value.trim()) {
        return true;
      }

      const keyword = routeFocus.value.trim().toLowerCase();
      const searchText = `${item.name} ${item.deviceTypeText} ${item.bindScopeText} ${item.detailText}`.toLowerCase();
      return searchText.includes(keyword);
    })
    .map((item) => ({
      ...item,
      actions: item.actions.map((action) =>
        action.key === 'monitor-view'
          ? {
              ...action,
              route: `/pages/device/monitor-view?id=${encodeURIComponent(String(action.payload?.id || item.id))}`,
            }
          : action,
      ),
    })),
);

const selectedCard = computed(() =>
  publicDeviceCards.value.find((item) => item.id === selectedDeviceId.value) || null,
);

const selectedActions = computed(() => selectedCard.value?.actions || []);
const currentError = computed(() => pageError.value || deviceStore.error);

const typePickerLabels = computed(() => deviceTypeOptions.value.map((item) => item.label));

const selectedSummary = computed(() => {
  if (selectedCard.value) {
    return `${selectedCard.value.deviceTypeText} / ${selectedCard.value.bindScopeText}`;
  }

  return '未选择现有设备，当前表单将用于新增公共设备。';
});

const filterSummaryText = computed(() =>
  routeFocus.value ? `当前已按“${routeFocus.value}”筛选公共设备` : '当前显示全部公共设备',
);

async function loadTypeOptions(storeId: string): Promise<void> {
  const result = await deviceApi.getPublicDeviceTypes({ lable: 'text' }, { storeId });
  const rawList = Array.isArray((result as Record<string, unknown>).data)
    ? ((result as Record<string, unknown>).data as Array<Record<string, unknown>>)
    : [];

  deviceTypeOptions.value = rawList.map((item, index) => ({
    value: stringifyId(item.id ?? item.value ?? index + 1),
    label: readNullableString(item.text ?? item.label ?? item.name, `类型 ${index + 1}`),
  }));
  updateTypeLabel();
}

async function loadSelectedDetail(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId || !selectedDeviceId.value) {
    return;
  }

  const detail = await deviceApi.getPublicDeviceDetail(
    { id: selectedDeviceId.value, store_id: storeId },
    { storeId },
  );
  applyPublicDetail(detail);
}

async function loadBundle(preserveSelection = true): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    pageError.value = '';
    resetForm();
    selectedDeviceId.value = '';
    return;
  }

  pageError.value = '';
  deviceStore.setContext(storeId);
  await Promise.all([
    deviceStore.loadStoreDevices(),
    loadTypeOptions(storeId),
  ]);

  if (deviceStore.error) {
    selectedDeviceId.value = '';
    resetForm();
    return;
  }

  const cards = publicDeviceCards.value;
  if (cards.length === 0) {
    selectedDeviceId.value = '';
    resetForm();
    return;
  }

  const nextSelectedId = preserveSelection && cards.some((item) => item.id === selectedDeviceId.value)
    ? selectedDeviceId.value
    : cards[0]?.id || '';

  selectedDeviceId.value = nextSelectedId;
  if (!nextSelectedId) {
    resetForm();
    return;
  }

  await loadSelectedDetail();
}

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshBundle(showSuccess = false, preserveSelection = true): Promise<void> {
  pageError.value = '';
  try {
    await loadBundle(preserveSelection);
    if (currentError.value) {
      showToast(currentError.value);
      return;
    }
    if (showSuccess) {
      showToast('公共设备已刷新');
    }
  } catch (error) {
    pageError.value = error instanceof Error ? error.message : '公共设备加载失败';
    selectedDeviceId.value = '';
    resetForm();
    showToast(pageError.value);
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshBundle(false, false);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

async function selectDevice(deviceId: string): Promise<void> {
  pageError.value = '';
  selectedDeviceId.value = deviceId;
  resetForm();
  form.id = deviceId;

  try {
    await loadSelectedDetail();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '公共设备详情加载失败');
  }
}

function startCreate(): void {
  selectedDeviceId.value = '';
  resetForm();
}

async function handleAction(action: DeviceActionItem): Promise<void> {
  pageError.value = '';
  try {
    if (action.actionType === 'navigate' && action.route) {
      navigateTo(action.route);
      return;
    }

    await deviceStore.runAction(action);
    await refreshBundle(false, true);
    if (currentError.value) {
      return;
    }
    showToast('设备动作已执行');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '设备动作执行失败');
  }
}

async function saveDeviceConfig(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    showToast('请先选择门店');
    return;
  }

  if (!canEdit.value) {
    showToast('当前账号没有编辑公共设备的权限');
    return;
  }

  if (!form.name.trim()) {
    showToast('请输入设备名称');
    return;
  }

  if (!form.type) {
    showToast('请选择设备类型');
    return;
  }

  if (!form.lock_no.trim() && form.type !== '4') {
    showToast('请输入设备编号');
    return;
  }

  saving.value = true;
  pageError.value = '';
  try {
    await deviceApi.savePublicDevice(
      {
        id: form.id || undefined,
        name: form.name.trim(),
        lock_no: form.lock_no.trim(),
        status: Number(form.status || '1'),
        is_pub: Number(form.is_pub || '1'),
        type: Number(form.type || '0'),
        lock_type: Number(form.lock_type || '1'),
        lock_sn: form.lock_sn.trim(),
        is_ai: Number(form.is_ai || '0'),
        led_is_bluetooth: Number(form.led_is_bluetooth || '0'),
        ktbl_prd_id: form.ktbl_prd_id.trim(),
        ktbl_dev_name: form.ktbl_dev_name.trim(),
        is_ktbl_only: Number(form.is_ktbl_only || '0'),
        ktbl_type: Number(form.ktbl_type || '1'),
        store_id: storeId,
      },
      { storeId },
    );
    await refreshBundle(false, Boolean(selectedDeviceId.value || form.id));
    if (currentError.value) {
      return;
    }
    showToast('公共设备已保存');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '公共设备保存失败');
  } finally {
    saving.value = false;
  }
}

function retryLoad(): void {
  void refreshBundle();
}

function hydrateRouteQuery(query?: Record<string, unknown>): void {
  const queryDeviceId = typeof query?.device_id === 'string' ? query.device_id : readH5QueryValue('device_id');
  const queryFocus = typeof query?.focus === 'string' ? query.focus : readH5QueryValue('focus');

  if (queryFocus) {
    routeFocus.value = queryFocus.trim();
  }
  if (queryDeviceId) {
    selectedDeviceId.value = queryDeviceId.trim();
  }
}

onLoad((query) => {
  hydrateRouteQuery(query as Record<string, unknown>);
});

onShow(() => {
  void refreshBundle();
});

onPullDownRefresh(() => {
  void refreshBundle(true);
});
</script>

<template>
  <MerchantPageShell title="公共设备" subtitle="公共设备绑定、基础控制和配置保存统一收口到当前门店">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.device')"
      title="无法访问公共设备"
      description="当前账号没有查看公共设备页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <SectionCard title="设备清单" subtitle="先选中设备，再查看详情或执行动作">
        <view v-if="routeFocus" class="soft-alert soft-alert--info">
          <view class="soft-alert__copy">
            <text class="soft-alert__title">设备快捷入口已生效</text>
            <text class="soft-alert__desc">{{ filterSummaryText }}</text>
          </view>
          <view class="soft-alert__actions">
            <button class="ghost-btn" @tap="routeFocus = ''; refreshBundle(false, false)" @click="routeFocus = ''; refreshBundle(false, false)">清除筛选</button>
            <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          </view>
        </view>
        <view v-if="deviceStore.loading" class="placeholder-text">公共设备加载中...</view>
        <view v-else-if="currentError" class="state-block">
          <text class="placeholder-text">{{ currentError }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <view v-else-if="publicDeviceCards.length === 0" class="placeholder-text">当前门店暂无公共设备，可直接填写下方表单新增。</view>
        <view v-else class="card-list">
          <button
            v-for="item in publicDeviceCards"
            :key="item.id"
            class="select-card page-panel"
            :class="{ 'select-card--active': selectedDeviceId === item.id }"
            @tap="selectDevice(item.id)"
          >
            <view class="select-card__head">
              <text class="select-card__title">{{ item.name }}</text>
              <text class="status-tag" :class="`status-tag--${item.statusTone}`">{{ item.statusText }}</text>
            </view>
            <text class="select-card__meta">{{ item.deviceTypeText }} / {{ item.bindScopeText }}</text>
            <text class="select-card__meta">{{ item.detailText }}</text>
          </button>
        </view>
      </SectionCard>

      <SectionCard title="配置详情" :subtitle="selectedSummary">
        <view class="action-row">
          <button class="ghost-btn" @tap="startCreate">新建设备</button>
          <button class="primary-btn" :disabled="saving || !canEdit" @tap="saveDeviceConfig">保存配置</button>
        </view>

        <DeviceActionPanel
          v-if="selectedActions.length > 0"
          title="设备动作"
          :actions="selectedActions"
          :disabled="deviceStore.actionLoading"
          @select="handleAction"
        />

        <view class="form-list">
          <view class="form-item">
            <text class="form-item__label">设备名称</text>
            <input v-model="form.name" class="text-input" :disabled="!canEdit" placeholder="请输入设备名称" />
          </view>
          <view class="form-item">
            <text class="form-item__label">设备编号</text>
            <input v-model="form.lock_no" class="text-input" :disabled="!canEdit" placeholder="请输入设备编号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">设备类型</text>
            <picker
              :disabled="!canEdit || typePickerLabels.length === 0"
              :range="typePickerLabels"
              @change="form.type = deviceTypeOptions[$event.detail.value]?.value || form.type; updateTypeLabel()"
            >
              <view class="text-input text-input--picker">{{ form.type_label || '请选择设备类型' }}</view>
            </picker>
          </view>
          <view class="form-item">
            <text class="form-item__label">状态</text>
            <view class="chip-row">
              <button
                v-for="item in statusOptions"
                :key="item.value"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.status === item.value }"
                :disabled="!canEdit"
                @tap="form.status = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">是否公共设备</text>
            <view class="chip-row">
              <button
                v-for="item in yesNoOptions"
                :key="item.value"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.is_pub === item.value }"
                :disabled="!canEdit"
                @tap="form.is_pub = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">产品类型</text>
            <view class="chip-row chip-row--compact">
              <button
                v-for="item in lockTypeOptions"
                :key="item.value"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.lock_type === item.value }"
                :disabled="!canEdit"
                @tap="form.lock_type = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">高级版编号</text>
            <input v-model="form.lock_sn" class="text-input" :disabled="!canEdit" placeholder="选填，高级版或盒子编号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">AI 锁球器</text>
            <view class="chip-row">
              <button
                v-for="item in yesNoOptions"
                :key="`ai-${item.value}`"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.is_ai === item.value }"
                :disabled="!canEdit"
                @tap="form.is_ai = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">灯光是否蓝牙</text>
            <view class="chip-row">
              <button
                v-for="item in yesNoOptions"
                :key="`led-${item.value}`"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.led_is_bluetooth === item.value }"
                :disabled="!canEdit"
                @tap="form.led_is_bluetooth = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">空调伴侣产品 ID</text>
            <input v-model="form.ktbl_prd_id" class="text-input" :disabled="!canEdit" placeholder="选填，空调伴侣产品 ID" />
          </view>
          <view class="form-item">
            <text class="form-item__label">空调伴侣名称</text>
            <input v-model="form.ktbl_dev_name" class="text-input" :disabled="!canEdit" placeholder="选填，空调伴侣设备名称" />
          </view>
          <view class="form-item">
            <text class="form-item__label">仅伴侣模式</text>
            <view class="chip-row">
              <button
                v-for="item in yesNoOptions"
                :key="`ktbl-only-${item.value}`"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.is_ktbl_only === item.value }"
                :disabled="!canEdit"
                @tap="form.is_ktbl_only = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">伴侣类型</text>
            <view class="chip-row">
              <button
                v-for="item in ktblTypeOptions"
                :key="item.value"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.ktbl_type === item.value }"
                :disabled="!canEdit"
                @tap="form.ktbl_type = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="补充信息" subtitle="兼容旧端返回的二维码和门店级配置摘要">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">二维码地址</text>
            <text class="kv-row__value kv-row__value--wrap">{{ form.access_qr || '-' }}</text>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.card-list,
.state-block,
.form-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.select-card {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  padding: 20rpx;
  text-align: left;
}

.select-card--active {
  border-color: rgba(14, 165, 233, 0.35);
  box-shadow: 0 0 0 2rpx rgba(14, 165, 233, 0.08);
}

.select-card__head {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.select-card__title {
  font-size: 26rpx;
  font-weight: 600;
  color: var(--merchant-text);
}

.select-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.form-item {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.form-item__label {
  font-size: 24rpx;
  color: var(--merchant-text);
}

.action-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}

.chip-row--compact .ghost-btn {
  min-width: 220rpx;
}

.ghost-btn--active {
  border-color: rgba(14, 165, 233, 0.3);
  background: rgba(14, 165, 233, 0.08);
  color: var(--merchant-primary);
}

.text-input--picker {
  display: flex;
  align-items: center;
}

.kv-row__value--wrap {
  max-width: 420rpx;
  text-align: right;
  word-break: break-all;
}
</style>
