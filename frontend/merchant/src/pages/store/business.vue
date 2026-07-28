<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreModuleTabs from '@/components/StoreModuleTabs.vue';
import StoreSubpageHero from '@/components/StoreSubpageHero.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useStoreConfigStateStore } from '@/stores';
import { storeApi, type Store } from '@/api';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, redirectTo, showToast } from '@/utils/navigation';
import { readNullableString } from '@/utils/formatters';
import { getStoreBusinessStatusText, getStoreBusinessStatusTone, normalizeStoreBusinessStatusCode } from '@/utils/storeStatus';

const storeConfigStore = useStoreConfigStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const form = reactive({
  business_status: 'OPEN',
  occurred_at: '',
  tq_business_start: '',
  tq_business_end: '',
  qp_business_start: '',
  qp_business_end: '',
});

const canEdit = computed(() => hasActionPermission('store.update') || hasActionPermission('merchant.super'));
const validationText = ref('');
const statusMenuOpen = ref(false);

const statusOptions = [
  { value: 'OPEN', label: '营业中', desc: '门店正常接单与预约' },
  { value: 'PAUSED', label: '暂停营业', desc: '门店暂不接待新订单' },
  { value: 'MAINTENANCE', label: '维护中', desc: '门店或设备正在维护' },
  { value: 'CLOSED', label: '已打烊', desc: '当日营业时间结束' },
] as const;

const selectedStatusLabel = computed(() => getStatusLabel(form.business_status));
const selectedStatusTone = computed(() => getStoreBusinessStatusTone(form.business_status));
const selectedStatusDesc = computed(() =>
  statusOptions.find((item) => item.value === normalizeStoreBusinessStatusCode(form.business_status))?.desc || '未设置营业状态',
);
const validationTone = computed(() => {
  if (!validationText.value) {
    return 'neutral';
  }

  return validationText.value.includes('可营业') ? 'success' : 'warning';
});
const businessHoursSummary = computed(() => {
  const tqRange = [form.tq_business_start, form.tq_business_end].filter(Boolean).join(' - ') || '未设置';
  const qpRange = [form.qp_business_start, form.qp_business_end].filter(Boolean).join(' - ') || '未设置';
  return [
    `台球营业时间：${tqRange}`,
    `棋牌营业时间：${qpRange}`,
  ].join(' / ');
});
const hasBusinessData = computed(() => Boolean(storeConfigStore.profile) || Boolean(storeConfigStore.businessHours));
const hasPartialSyncError = computed(() => Boolean(storeConfigStore.error) && hasBusinessData.value);
const overviewCards = computed(() => [
  {
    key: 'status',
    label: '当前状态',
    value: selectedStatusLabel.value,
    hint: selectedStatusDesc.value,
  },
  {
    key: 'billiards',
    label: '台球时段',
    value: [form.tq_business_start, form.tq_business_end].filter(Boolean).join(' - ') || '未设置',
    hint: '用于台球房型营业时间校验',
  },
  {
    key: 'board',
    label: '棋牌时段',
    value: [form.qp_business_start, form.qp_business_end].filter(Boolean).join(' - ') || '未设置',
    hint: '用于棋牌房型营业时间校验',
  },
]);

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

function getStatusLabel(value: string): string {
  return getStoreBusinessStatusText(value, '营业中');
}

function toggleStatusMenu(): void {
  if (!canEdit.value) {
    return;
  }

  statusMenuOpen.value = !statusMenuOpen.value;
}

function handleSelectStatus(nextValue: string): void {
  form.business_status = normalizeStoreBusinessStatusCode(nextValue);
  statusMenuOpen.value = false;
}

function readHourValue(record: Record<string, unknown> | null | undefined, keys: string[]): string {
  if (!record) {
    return '';
  }

  for (const key of keys) {
    const value = readNullableString(record[key], '');
    if (value) {
      return value;
    }
  }

  return '';
}

async function loadBusiness(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  storeConfigStore.setStoreId(storeId);
  await storeConfigStore.loadStoreBundle(storeId);
  const hours = (storeConfigStore.businessHours || {}) as Record<string, unknown>;
  form.business_status = normalizeStoreBusinessStatusCode(
    readHourValue(hours, ['business_status'])
    || storeConfigStore.profile?.businessStatusText
    || 'OPEN',
  );
  form.occurred_at = readHourValue(hours, ['occurred_at', 'occurredAt']);
  form.tq_business_start = readHourValue(hours, ['tq_business_start', 'tqBusinessStart']);
  form.tq_business_end = readHourValue(hours, ['tq_business_end', 'tqBusinessEnd']);
  form.qp_business_start = readHourValue(hours, ['qp_business_start', 'qpBusinessStart']);
  form.qp_business_end = readHourValue(hours, ['qp_business_end', 'qpBusinessEnd']);
  validationText.value = '';
}

async function refreshBusiness(showSuccess = false): Promise<void> {
  try {
    await loadBusiness();
    if (showSuccess && !storeConfigStore.error) {
      showToast('营业状态已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '营业状态加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshBusiness();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

async function submitBusiness(): Promise<void> {
  if (!canEdit.value) {
    showToast('当前角色没有编辑营业状态的权限');
    return;
  }

  try {
    await storeConfigStore.updateProfile({
      business_status: normalizeStoreBusinessStatusCode(form.business_status),
    });
    await storeConfigStore.updateBusinessHours({
      occurred_at: form.occurred_at || undefined,
      business_status: normalizeStoreBusinessStatusCode(form.business_status),
      tq_business_start: form.tq_business_start || undefined,
      tq_business_end: form.tq_business_end || undefined,
      qp_business_start: form.qp_business_start || undefined,
      qp_business_end: form.qp_business_end || undefined,
    });
    showToast('营业状态已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '营业状态更新失败');
  }
}

async function validateBusiness(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  try {
    const result = await storeApi.validateBusinessHours(storeId, {
      occurred_at: form.occurred_at || undefined,
    }, { storeId });
    validationText.value = result.valid
      ? `当前时段可营业${result.nextOpenAt ? `，下次切换时间 ${result.nextOpenAt}` : ''}`
      : result.reason || '当前时段不可营业';
    showToast('营业时间校验完成');
  } catch (error) {
    validationText.value = error instanceof Error ? error.message : '营业时间校验失败';
    showToast(validationText.value);
  }
}

function goToStoreOverview(): void {
  redirectTo(MERCHANT_APP_ROUTES.storeIndex);
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshBusiness();
});

onPullDownRefresh(() => {
  void refreshBusiness(true);
});
</script>

<template>
  <MerchantPageShell
    title="营业状态"
    subtitle="营业状态与营业时间统一绑定当前门店"
    :fallback-route="MERCHANT_APP_ROUTES.storeIndex"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.store')"
      title="无法访问营业状态"
      description="当前账号没有查看营业状态页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <StoreModuleTabs />

      <StoreSubpageHero
        icon-title="营业状态"
        :title="currentStoreSummary.storeName || '营业状态设置'"
        :description="selectedStatusDesc"
        :cards="overviewCards"
      >
        <template #aside>
          <text class="status-tag" :class="`status-tag--${selectedStatusTone}`">
            {{ selectedStatusLabel }}
          </text>
        </template>
        <template #actions>
          <view class="shortcut-grid">
            <button class="ghost-btn shortcut-btn" @tap="validateBusiness" @click="validateBusiness">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">营业校验</text>
                <text class="shortcut-btn__desc">按校验时间立即检查当前门店是否可营业</text>
              </view>
            </button>
            <button class="ghost-btn shortcut-btn" @tap="goToStoreOverview" @click="goToStoreOverview">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">返回总览</text>
                <text class="shortcut-btn__desc">回到门店总览继续查看房间和价格配置</text>
              </view>
            </button>
          </view>
        </template>
      </StoreSubpageHero>

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">营业配置已回显，但同步有异常</text>
          <text class="soft-alert__desc">{{ storeConfigStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshBusiness(true)" @click="refreshBusiness(true)">重新同步</button>
          <button class="ghost-btn" @tap="goToStoreOverview" @click="goToStoreOverview">返回总览</button>
        </view>
      </view>

      <SectionCard title="状态设置" subtitle="修改当前门店营业状态和校验时间">
        <view v-if="storeConfigStore.loading && !storeConfigStore.profile" class="placeholder-text">营业状态加载中...</view>
        <view v-else-if="storeConfigStore.error && !storeConfigStore.profile" class="state-block">
          <text class="placeholder-text">{{ storeConfigStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshBusiness()">重新加载</button>
        </view>
        <template v-else>
          <view class="form-list">
            <view class="form-item">
              <text class="form-item__label">营业状态</text>
              <button class="status-picker-btn" :disabled="!canEdit" @tap="toggleStatusMenu" @click="toggleStatusMenu">
                <text class="status-picker-btn__value">{{ selectedStatusLabel || '请选择营业状态' }}</text>
                <text class="status-picker-btn__hint">{{ selectedStatusDesc }}</text>
              </button>
              <view v-if="statusMenuOpen" class="status-option-list">
                <button
                  v-for="item in statusOptions"
                  :key="item.value"
                  class="status-option"
                  :class="{ 'status-option--active': item.value === normalizeStoreBusinessStatusCode(form.business_status) }"
                  @tap="handleSelectStatus(item.value)"
                  @click="handleSelectStatus(item.value)"
                >
                  <view class="status-option__copy">
                    <text class="status-option__label">{{ item.label }}</text>
                    <text class="status-option__desc">{{ item.desc }}</text>
                  </view>
                </button>
              </view>
            </view>
            <view class="form-item">
              <text class="form-item__label">校验时间</text>
              <input v-model="form.occurred_at" class="text-input" :disabled="!canEdit" placeholder="例如 2026-06-12 10:00" />
            </view>
          </view>
          <view class="action-row">
            <button class="ghost-btn" @tap="validateBusiness">校验营业时间</button>
            <button class="primary-btn" :disabled="!canEdit || storeConfigStore.saving" @tap="submitBusiness">保存营业状态</button>
          </view>
        </template>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认营业配置和校验时间属于当前门店">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">营业校验</text>
            <text class="kv-row__value">{{ validationText || '尚未校验' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="营业时段" :subtitle="businessHoursSummary">
        <view class="hours-grid">
          <view class="hours-card">
            <text class="hours-card__title">台球营业时间</text>
            <text class="hours-card__desc">用于台球房型的预约与营业校验</text>
            <view class="time-row">
              <input v-model="form.tq_business_start" class="text-input" :disabled="!canEdit" placeholder="开始时间，如 10:00" />
              <input v-model="form.tq_business_end" class="text-input" :disabled="!canEdit" placeholder="结束时间，如 23:00" />
            </view>
          </view>
          <view class="hours-card">
            <text class="hours-card__title">棋牌营业时间</text>
            <text class="hours-card__desc">用于棋牌房型的预约与营业校验</text>
            <view class="time-row">
              <input v-model="form.qp_business_start" class="text-input" :disabled="!canEdit" placeholder="开始时间，如 10:00" />
              <input v-model="form.qp_business_end" class="text-input" :disabled="!canEdit" placeholder="结束时间，如 23:00" />
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="营业校验结果" subtitle="用于验证指定时间是否允许营业">
        <view class="validation-card" :class="`validation-card--${validationTone}`">
          <text class="validation-card__label">校验反馈</text>
          <text class="validation-card__value">{{ validationText || '尚未校验，请先填写校验时间后执行校验。' }}</text>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.hours-card__desc {
  font-size: 22rpx;
  color: var(--merchant-muted);
  line-height: 1.6;
}

.hours-card,
.validation-card {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  min-height: 148rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 251, 247, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.hours-card__title,
.validation-card__value {
  font-size: 28rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.5;
}

.form-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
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

.hours-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.time-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.action-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.status-picker-btn {
  width: 100%;
  min-height: 104rpx;
  padding: 18rpx 22rpx;
  border-radius: 22rpx;
  border: 1rpx solid var(--merchant-border);
  background: rgba(255, 255, 255, 0.98);
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: center;
  gap: 8rpx;
  text-align: left;
  box-shadow: none;
}

.status-picker-btn__value {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.status-picker-btn__hint {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.status-option-list {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.status-option {
  width: 100%;
  min-height: 96rpx;
  padding: 18rpx 20rpx;
  border-radius: 22rpx;
  border: 1rpx solid rgba(255, 163, 88, 0.14);
  background: rgba(255, 250, 245, 0.98);
  text-align: left;
  box-shadow: none;
}

.status-option--active {
  border-color: rgba(255, 138, 25, 0.28);
  background: rgba(255, 244, 227, 0.96);
}

.status-option__copy {
  display: flex;
  flex-direction: column;
  gap: 6rpx;
}

.status-option__label {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.status-option__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.validation-card--success {
  background: rgba(241, 255, 247, 0.98);
  border-color: rgba(44, 207, 145, 0.2);
}

.validation-card--warning {
  background: rgba(255, 249, 240, 0.98);
  border-color: rgba(255, 178, 58, 0.2);
}

.validation-card--neutral {
  background: rgba(255, 251, 247, 0.96);
}

.validation-card__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.shortcut-btn {
  min-height: 124rpx;
  padding: 20rpx 22rpx;
  justify-content: flex-start;
  border-radius: 24rpx;
}

.shortcut-btn__copy {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  align-items: flex-start;
  text-align: left;
}

.shortcut-btn__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.shortcut-btn__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}
</style>
