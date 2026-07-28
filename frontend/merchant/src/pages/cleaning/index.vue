<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import DeviceActionPanel from '@/components/DeviceActionPanel.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useCleaningStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import type { DeviceActionItem } from '@/types';
import type { Store } from '@/api';

const cleaningStore = useCleaningStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const filters = reactive({
  keyword: '',
  tab: 'pending',
});

const pendingTasks = computed(() => cleaningStore.pendingTasks);
const activeTasks = computed(() => cleaningStore.activeTasks);
const completedLikeTasks = computed(() => cleaningStore.completedLikeTasks);

const summaryRows = computed(() => [
  { label: '待清洁', value: String(pendingTasks.value.length) },
  { label: '清洁中', value: String(activeTasks.value.length) },
  { label: '其他任务', value: String(completedLikeTasks.value.length) },
]);

const filteredTasks = computed(() => {
  const source =
    filters.tab === 'active'
      ? activeTasks.value
      : filters.tab === 'others'
        ? completedLikeTasks.value
        : pendingTasks.value;

  if (!filters.keyword.trim()) {
    return source;
  }

  const keyword = filters.keyword.trim();
  return source.filter((item) => `${item.roomName}${item.categoryName}${item.reminderText}`.includes(keyword));
});
const hasFilters = computed(() => Boolean(filters.keyword.trim()) || filters.tab !== 'pending');
const hasTaskData = computed(() => cleaningStore.tasks.length > 0);
const filterSummaryText = computed(() => {
  const tabLabel = filters.tab === 'active' ? '清洁中' : filters.tab === 'others' ? '其他' : '待清洁';
  return filters.keyword.trim() ? `${tabLabel} / 关键字：${filters.keyword.trim()}` : tabLabel;
});

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshTasks(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  cleaningStore.setStoreId(storeId);

  try {
    await cleaningStore.loadTasks();
    if (showSuccess) {
      showToast('保洁任务已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '保洁任务加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshTasks();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

async function handleTaskAction(taskId: string, action: DeviceActionItem): Promise<void> {
  try {
    if (action.key === 'start-cleaning') {
      await cleaningStore.startTask(taskId);
    } else if (action.key === 'finish-cleaning') {
      await cleaningStore.finishTask(taskId);
    } else {
      return;
    }

    showToast('保洁任务已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '保洁任务处理失败');
  }
}

async function handleDeviceAction(action: DeviceActionItem): Promise<void> {
  try {
    await cleaningStore.runDeviceAction(action);
    if (currentStoreSummary.value.storeId) {
      await cleaningStore.loadTasks();
    }
    showToast('辅助设备动作已执行');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '辅助设备动作失败');
  }
}

function openDetail(taskId: string): void {
  navigateTo(`${MERCHANT_APP_ROUTES.cleaningDetail}?task_id=${encodeURIComponent(taskId)}`);
}

function retryLoad(): void {
  void refreshTasks();
}

function resetFilters(): void {
  filters.keyword = '';
  filters.tab = 'pending';
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshTasks();
});

onPullDownRefresh(() => {
  void refreshTasks(true);
});

</script>

<template>
  <MerchantPageShell title="保洁管理" hero-subtitle="协同清洁">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.cleaning')"
      title="无法访问保洁管理"
      description="当前账号没有查看保洁任务页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view class="search-panel page-panel">
        <view class="search-box">
          <input v-model="filters.keyword" class="search-box__input" placeholder="搜索房间/关键字" />
        </view>
        <button class="ghost-btn search-panel__action" @tap="hasFilters ? resetFilters() : refreshTasks(true)" @click="hasFilters ? resetFilters() : refreshTasks(true)">
          {{ hasFilters ? '重置' : '刷新' }}
        </button>
      </view>

      <view v-if="cleaningStore.error && hasTaskData" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">保洁任务未完全同步</text>
          <text class="soft-alert__desc">{{ cleaningStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshTasks(true)" @click="refreshTasks(true)">重新同步</button>
          <button class="ghost-btn" @tap="resetFilters" @click="resetFilters">重置筛选</button>
        </view>
      </view>

      <view class="summary-grid">
        <view v-for="item in summaryRows" :key="item.label" class="summary-card page-panel">
          <text class="summary-card__label">{{ item.label }}</text>
          <text class="summary-card__value">{{ item.value }}</text>
        </view>
      </view>

      <SectionCard title="当前上下文" subtitle="确认当前任务列表属于当前门店与当前保洁筛选">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '当前门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">筛选视角</text>
            <text class="kv-row__value">{{ filterSummaryText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ cleaningStore.error && hasTaskData ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <view class="tabs page-panel">
        <view class="tabs__row">
          <view class="tabs__item" :class="{ 'tabs__item--active': filters.tab === 'pending' }" @click="filters.tab = 'pending'" @tap="filters.tab = 'pending'">待清洁</view>
          <view class="tabs__item" :class="{ 'tabs__item--active': filters.tab === 'active' }" @click="filters.tab = 'active'" @tap="filters.tab = 'active'">清洁中</view>
          <view class="tabs__item" :class="{ 'tabs__item--active': filters.tab === 'others' }" @click="filters.tab = 'others'" @tap="filters.tab = 'others'">其他</view>
        </view>
      </view>

      <SectionCard title="任务列表" :subtitle="currentStoreSummary.storeName || '当前门店'">
        <view v-if="cleaningStore.loading && !hasTaskData" class="placeholder-text">保洁任务加载中...</view>
        <view v-else-if="cleaningStore.error && !hasTaskData" class="state-block">
          <text class="placeholder-text">{{ cleaningStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad" @click="retryLoad">重新加载</button>
        </view>
        <view v-else-if="filteredTasks.length === 0" class="placeholder-text">当前条件下暂无保洁任务。</view>
        <view v-else class="task-list">
          <view v-for="item in filteredTasks" :key="item.id" class="task-card page-panel">
            <view class="task-card__head">
              <view class="task-card__avatar">{{ item.roomName.slice(0, 1) }}</view>
              <view class="task-card__identity">
                <view class="task-card__title-row">
                  <text class="task-card__title">{{ item.roomName }}</text>
                  <text class="status-tag" :class="`status-tag--${item.statusTone}`">{{ item.statusText }}</text>
                </view>
                <text class="task-card__meta">{{ item.categoryName }} / {{ item.roomStatusText }}</text>
                <text class="task-card__meta">{{ item.reminderText }}</text>
              </view>
            </view>

            <DeviceActionPanel title="辅助设备" :actions="item.deviceActions" @select="handleDeviceAction" />
            <DeviceActionPanel title="任务动作" :actions="item.taskActions" @select="handleTaskAction(item.roomId, $event)" />
            <button class="ghost-btn task-card__detail" @tap="openDetail(item.id)" @click="openDetail(item.id)">查看任务详情</button>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.search-panel {
  padding: 24rpx;
  display: flex;
  align-items: center;
  gap: 18rpx;
}

.search-box {
  flex: 1;
  min-height: 92rpx;
  padding: 0 28rpx;
  border-radius: 999rpx;
  border: 1rpx solid var(--merchant-line);
  background: #f7f4ef;
  display: flex;
  align-items: center;
}

.search-box__input {
  width: 100%;
  font-size: 28rpx;
}

.search-panel__action {
  min-width: 132rpx;
  min-height: 76rpx;
  padding: 0 24rpx;
  font-size: 24rpx;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18rpx;
}

.summary-card {
  padding: 22rpx 16rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10rpx;
}

.summary-card__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.summary-card__value {
  font-size: 40rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.tabs {
  padding: 22rpx;
}

.tabs__row {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18rpx;
}

.tabs__item {
  min-height: 72rpx;
  border-radius: 999rpx;
  background: #f1efec;
  color: #9c968e;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 26rpx;
  font-weight: 700;
}

.tabs__item--active {
  background: linear-gradient(180deg, #ffcb4d 0%, #ffb321 100%);
  color: #fff;
}

.task-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.task-card {
  padding: 24rpx;
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.task-card__head {
  display: flex;
  gap: 18rpx;
}

.task-card__avatar {
  width: 88rpx;
  height: 88rpx;
  border-radius: 50%;
  background: linear-gradient(180deg, #ffcb4d 0%, #ffb321 100%);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 34rpx;
  font-weight: 700;
  flex-shrink: 0;
}

.task-card__identity {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.task-card__title-row {
  display: flex;
  align-items: center;
  gap: 12rpx;
  flex-wrap: wrap;
}

.task-card__title {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.task-card__meta {
  font-size: 24rpx;
  color: var(--merchant-muted);
}

.task-card__detail {
  align-self: flex-start;
}

.state-block__action {
  align-self: flex-start;
}
</style>
