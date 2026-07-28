<script setup lang="ts">
import { computed } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import WorkbenchMetricCard from '@/components/WorkbenchMetricCard.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useStatisticStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import type { Store } from '@/api';

const statisticStore = useStatisticStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();

const presetOptions = [
  { key: 'today', label: '今日' },
  { key: 'yesterday', label: '昨天' },
  { key: 'this-week', label: '本周' },
  { key: 'this-month', label: '本月' },
] as const;

const topRankingRows = computed(() => statisticStore.rankingRows.slice(0, 5));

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
      showToast('营收统计已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '营收统计加载失败');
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

async function handlePresetChange(preset: (typeof presetOptions)[number]['key']): Promise<void> {
  statisticStore.setPreset(preset);
  try {
    await refreshStatistics();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '营收统计加载失败');
  }
}

function openOrdersStats(): void {
  navigateTo(MERCHANT_APP_ROUTES.statisticOrders);
}

function openStoreRanking(): void {
  navigateTo(MERCHANT_APP_ROUTES.statisticStoreRanking);
}

onShow(() => {
  void refreshStatistics();
});

onPullDownRefresh(() => {
  void refreshStatistics(true);
});
</script>

<template>
  <MerchantPageShell title="流水统计">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.statistic')"
      title="无法访问流水统计"
      description="当前账号没有查看统计页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="statisticStore.error && statisticStore.summaryCards.length > 0" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">统计数据未完全同步</text>
          <text class="soft-alert__desc">{{ statisticStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshStatistics(true)" @click="refreshStatistics(true)">重新同步</button>
          <button class="ghost-btn" @tap="openOrdersStats" @click="openOrdersStats">订单统计</button>
        </view>
      </view>

      <SectionCard title="经营统计" :subtitle="`${currentStoreSummary.storeName || '当前门店'} / ${statisticStore.rangeText}`">
        <view v-if="statisticStore.loading && statisticStore.summaryCards.length === 0" class="placeholder-text">经营统计加载中...</view>
        <view v-else-if="statisticStore.error && statisticStore.summaryCards.length === 0" class="state-block">
          <text class="placeholder-text">{{ statisticStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshStatistics(true)" @click="refreshStatistics(true)">重新加载</button>
        </view>
        <template v-else>
        <view class="preset-row">
          <button
            v-for="item in presetOptions"
            :key="item.key"
            class="preset-pill"
            :class="{ 'preset-pill--active': statisticStore.selectedPreset === item.key }"
            @tap="handlePresetChange(item.key)"
          >
            {{ item.label }}
          </button>
        </view>

        <view class="metric-grid">
          <WorkbenchMetricCard
            v-for="item in statisticStore.summaryCards.slice(0, 4)"
            :key="item.key"
            :title="item.title"
            :value="item.value"
            :subtitle="item.subtitle"
            :trend="item.trend"
            :tone="item.tone"
          />
        </view>
        </template>
      </SectionCard>

      <SectionCard title="门店排行">
        <view class="section-actions">
          <button class="ghost-btn section-actions__button" @tap="openOrdersStats">订单统计</button>
          <button class="ghost-btn section-actions__button" @tap="openStoreRanking">门店排行</button>
        </view>
        <view v-if="topRankingRows.length === 0" class="placeholder-text">暂无排行数据。</view>
        <view v-else class="ranking-list">
          <view v-for="(item, index) in topRankingRows" :key="item.key" class="ranking-row page-panel">
            <text class="ranking-row__index">#{{ index + 1 }}</text>
            <view class="ranking-row__content">
              <text class="ranking-row__name">{{ item.name }}</text>
              <text class="ranking-row__detail">{{ item.detailText }}</text>
            </view>
            <text class="ranking-row__value">{{ item.valueText }}</text>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.section-actions {
  display: flex;
  gap: 16rpx;
  margin-bottom: 16rpx;
}

.section-actions__button {
  flex: 1;
}

.preset-row {
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx;
}

.preset-pill {
  min-width: 116rpx;
  min-height: 68rpx;
  border-radius: 999rpx;
  background: #f1efec;
  color: #8f8a82;
  font-size: 26rpx;
  font-weight: 700;
}

.preset-pill--active {
  background: linear-gradient(180deg, #ff8d2d 0%, #ff7211 100%);
  color: #fff;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18rpx;
}

.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.ranking-list {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.ranking-row {
  display: grid;
  grid-template-columns: 64rpx minmax(0, 1fr) auto;
  gap: 16rpx;
  align-items: center;
  padding: 20rpx;
}

.ranking-row__index,
.ranking-row__value {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-primary);
}

.ranking-row__content {
  display: flex;
  flex-direction: column;
  gap: 6rpx;
}

.ranking-row__name {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.ranking-row__detail {
  font-size: 22rpx;
  color: var(--merchant-muted);
}
</style>
