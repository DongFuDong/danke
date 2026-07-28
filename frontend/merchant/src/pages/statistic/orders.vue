<script setup lang="ts">
import { computed, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useStatisticStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateBackOrTo, navigateTo, showToast } from '@/utils/navigation';
import type { Store } from '@/api';

const statisticStore = useStatisticStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const orderCharts = computed(() =>
  statisticStore.charts.filter((item) => item.key === 'order-status' || item.key === 'daily-revenue'),
);
const hasOrderStats = computed(() => statisticStore.orderStatusRows.length > 0 || orderCharts.value.length > 0);
const hasPartialSyncError = computed(() => Boolean(statisticStore.error) && hasOrderStats.value);
const summaryRows = computed(() => [
  { label: '当前门店', value: currentStoreSummary.value.storeName || '当前门店' },
  { label: '时间范围', value: statisticStore.rangeText },
  { label: '订单状态数', value: `${statisticStore.orderStatusRows.length} 项` },
  { label: '图表数量', value: `${orderCharts.value.length} 项` },
]);

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function loadStatistics(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  statisticStore.setStoreId(storeId);
  await statisticStore.loadStatisticBundle(visibleStores.value);
}

async function refreshStatistics(showSuccess = false): Promise<void> {
  try {
    await loadStatistics();
    if (showSuccess && !statisticStore.error) {
      showToast('订单统计已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '订单统计加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshStatistics();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshStatistics();
});

onPullDownRefresh(() => {
  void refreshStatistics(true);
});
</script>

<template>
  <MerchantPageShell
    title="订单统计"
    subtitle="订单状态分布、营收对比和当前门店的主路径统计"
    :fallback-route="MERCHANT_APP_ROUTES.statistic"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.statistic')"
      title="无法访问订单统计"
      description="当前账号没有查看订单统计页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">订单统计已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ statisticStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshStatistics(true)" @click="refreshStatistics(true)">重新同步</button>
          <button class="ghost-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')">返回统计首页</button>
        </view>
      </view>

      <SectionCard title="统计范围" :subtitle="`${currentStoreSummary.storeName || '当前门店'} / ${statisticStore.rangeText}`">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">时间范围</text>
            <text class="kv-row__value">{{ statisticStore.rangeText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">最近刷新</text>
            <text class="kv-row__value">{{ statisticStore.lastLoadedAt ? statisticStore.lastLoadedAt.replace('T', ' ').slice(0, 16) : '暂无' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认当前订单统计属于当前门店与当前时间范围">
        <view class="kv-list">
          <view v-for="item in summaryRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="订单状态分布">
        <view v-if="statisticStore.loading && statisticStore.orderStatusRows.length === 0" class="placeholder-text">订单统计加载中...</view>
        <view v-else-if="statisticStore.error && statisticStore.orderStatusRows.length === 0" class="state-block">
          <text class="placeholder-text">{{ statisticStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshStatistics()">重新加载</button>
        </view>
        <view v-else-if="statisticStore.orderStatusRows.length === 0" class="placeholder-text">当前时间范围暂无订单数据。</view>
        <view v-else class="status-list">
          <view v-for="item in statisticStore.orderStatusRows" :key="item.key" class="status-card page-panel">
            <text class="status-card__label">{{ item.label }}</text>
            <text class="status-card__value">{{ item.valueText }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="订单统计图表">
        <view v-if="orderCharts.length === 0" class="placeholder-text">暂无订单统计图表数据。</view>
        <view v-else class="chart-list">
          <view v-for="item in orderCharts" :key="item.key" class="chart-card page-panel">
            <text class="chart-card__title">{{ item.title }}</text>
            <text class="chart-card__summary">{{ item.summaryText }}</text>
            <view class="point-list">
              <view v-for="point in item.points" :key="`${item.key}-${point.label}`" class="point-row">
                <text class="point-row__label">{{ point.label }}</text>
                <text class="point-row__value">{{ point.valueText }}</text>
              </view>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="快捷入口" subtitle="继续查看经营总览、门店排行或返回统计首页">
        <view class="shortcut-grid">
          <button class="ghost-btn shortcut-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">统计首页</text>
              <text class="shortcut-btn__desc">回到经营概览继续查看摘要和趋势</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.statisticStoreRanking)" @click="navigateTo(MERCHANT_APP_ROUTES.statisticStoreRanking)">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">门店排行</text>
              <text class="shortcut-btn__desc">查看当前可见门店的排行表现</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="refreshStatistics(true)" @click="refreshStatistics(true)">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">重新同步</text>
              <text class="shortcut-btn__desc">重新拉取订单状态分布与统计图表</text>
            </view>
          </button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.status-list,
.state-block,
.chart-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.status-card,
.chart-card {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  padding: 20rpx;
}

.status-card__label,
.chart-card__title,
.point-row__value {
  font-size: 24rpx;
  font-weight: 600;
}

.status-card__value,
.chart-card__summary,
.point-row__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.point-list {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.point-row {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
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
