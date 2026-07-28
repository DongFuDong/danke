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
import { readH5QueryValue } from '@/utils/h5Query';
import { showToast } from '@/utils/navigation';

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
const pageError = ref('');
const routeFocus = ref('');

const form = reactive({
  id: '',
  name: '',
  prd_type: '1',
  device_no: '',
  device_id: '',
});

const prdTypeOptions: SelectOption[] = [
  { label: '8 寸旗舰型', value: '1' },
  { label: '5 寸门禁', value: '2' },
];

const canEdit = computed(() =>
  hasActionPermission('device.access.update')
  || hasActionPermission('device.cupboard.update')
  || hasActionPermission('merchant.super'),
);

function isAccessDevice(item: DeviceBindingCard): boolean {
  const text = `${item.deviceTypeText} ${item.name}`.toLowerCase();
  return text.includes('门') || text.includes('柜') || text.includes('access') || text.includes('door');
}

function pickValue(record: Record<string, unknown>, keys: string[], fallback = ''): string {
  for (const key of keys) {
    const value = record[key];
    if (value === null || value === undefined) {
      continue;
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

function resetForm(): void {
  form.id = '';
  form.name = '';
  form.prd_type = '1';
  form.device_no = '';
  form.device_id = '';
}

function applyAccessDetail(detail: Record<string, unknown>): void {
  form.id = pickValue(detail, ['id', 'device_id', 'deviceId'], form.id);
  form.name = pickValue(detail, ['name', 'device_name'], form.name);
  form.prd_type = pickValue(detail, ['prd_type', 'prdType'], '1');
  form.device_no = pickValue(detail, ['deviceNo', 'device_no', 'sn'], '');
  form.device_id = pickValue(detail, ['deviceId', 'device_id'], '');
}

const accessCards = computed(() =>
  deviceStore.deviceCards
    .filter((item) => isAccessDevice(item))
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
      actions: item.actions.filter((action) => action.key !== 'monitor-view'),
    })),
);

const selectedCard = computed(() =>
  accessCards.value.find((item) => item.id === selectedDeviceId.value) || null,
);

const selectedActions = computed(() => selectedCard.value?.actions || []);
const currentError = computed(() => pageError.value || deviceStore.error);

const selectedSummary = computed(() => {
  if (selectedCard.value) {
    return `${selectedCard.value.deviceTypeText} / ${selectedCard.value.bindScopeText}`;
  }

  return '未选择现有门禁设备，当前表单将用于新增门禁或柜门配置。';
});

const filterSummaryText = computed(() =>
  routeFocus.value ? `当前已按“${routeFocus.value}”筛选门禁设备` : '当前显示全部门禁和柜门设备',
);

async function loadSelectedDetail(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId || !selectedDeviceId.value) {
    return;
  }

  const detail = await deviceApi.getAccessDeviceDetail(
    { id: selectedDeviceId.value, store_id: storeId },
    { storeId },
  );
  applyAccessDetail(detail);
}

async function loadBundle(preserveSelection = true): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    pageError.value = '';
    selectedDeviceId.value = '';
    resetForm();
    return;
  }

  pageError.value = '';
  deviceStore.setContext(storeId);
  await deviceStore.loadStoreDevices();

  if (deviceStore.error) {
    selectedDeviceId.value = '';
    resetForm();
    return;
  }

  const cards = accessCards.value;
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
      showToast('门禁柜门设备已刷新');
    }
  } catch (error) {
    pageError.value = error instanceof Error ? error.message : '门禁设备加载失败';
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
    showToast(error instanceof Error ? error.message : '门禁设备详情加载失败');
  }
}

function startCreate(): void {
  selectedDeviceId.value = '';
  resetForm();
}

async function handleAction(action: DeviceActionItem): Promise<void> {
  pageError.value = '';
  try {
    await deviceStore.runAction(action);
    await refreshBundle(false, true);
    if (currentError.value) {
      return;
    }
    showToast('门禁动作已执行');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门禁动作执行失败');
  }
}

async function saveDeviceConfig(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    showToast('请先选择门店');
    return;
  }

  if (!canEdit.value) {
    showToast('当前账号没有编辑门禁设备的权限');
    return;
  }

  if (!form.name.trim()) {
    showToast('请输入设备名称');
    return;
  }

  if (!form.device_no.trim()) {
    showToast('请输入设备编号');
    return;
  }

  saving.value = true;
  pageError.value = '';
  try {
    await deviceApi.saveAccessDevice(
      {
        id: form.id || undefined,
        name: form.name.trim(),
        prd_type: Number(form.prd_type || '1'),
        device_no: form.device_no.trim(),
        device_id: form.prd_type === '1' ? form.device_id.trim() : '',
        store_id: storeId,
      },
      { storeId },
    );
    await refreshBundle(false, Boolean(selectedDeviceId.value || form.id));
    if (currentError.value) {
      return;
    }
    showToast('门禁设备已保存');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门禁设备保存失败');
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
  <MerchantPageShell title="门禁柜门" subtitle="门禁、柜门设备详情和配置保存统一收口到当前门店">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.device')"
      title="无法访问门禁页"
      description="当前账号没有查看门禁设备页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <SectionCard title="门禁设备" subtitle="选择设备后可查看状态、执行动作和修改配置">
        <view v-if="routeFocus" class="soft-alert soft-alert--info">
          <view class="soft-alert__copy">
            <text class="soft-alert__title">门禁快捷入口已生效</text>
            <text class="soft-alert__desc">{{ filterSummaryText }}</text>
          </view>
          <view class="soft-alert__actions">
            <button class="ghost-btn" @tap="routeFocus = ''; refreshBundle(false, false)" @click="routeFocus = ''; refreshBundle(false, false)">清除筛选</button>
            <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          </view>
        </view>
        <view v-if="deviceStore.loading" class="placeholder-text">门禁设备加载中...</view>
        <view v-else-if="currentError" class="state-block">
          <text class="placeholder-text">{{ currentError }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <view v-else-if="accessCards.length === 0" class="placeholder-text">当前门店暂无门禁或柜门设备，可直接填写下方表单新增。</view>
        <view v-else class="card-list">
          <button
            v-for="item in accessCards"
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
          title="门禁动作"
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
            <text class="form-item__label">产品类型</text>
            <view class="chip-row">
              <button
                v-for="item in prdTypeOptions"
                :key="item.value"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.prd_type === item.value }"
                :disabled="!canEdit"
                @tap="form.prd_type = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">设备编号</text>
            <input v-model="form.device_no" class="text-input" :disabled="!canEdit" placeholder="请输入设备编号" />
          </view>
          <view v-if="form.prd_type === '1'" class="form-item">
            <text class="form-item__label">设备 ID</text>
            <input v-model="form.device_id" class="text-input" :disabled="!canEdit" placeholder="请输入设备 ID" />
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

.ghost-btn--active {
  border-color: rgba(14, 165, 233, 0.3);
  background: rgba(14, 165, 233, 0.08);
  color: var(--merchant-primary);
}
</style>
