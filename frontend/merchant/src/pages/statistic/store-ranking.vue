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
const hasRankingRows = computed(() => statisticStore.rankingRows.length > 0);
const hasPartialSyncError = computed(() => Boolean(statisticStore.error) && hasRankingRows.value);
const visibleStoreCountText = computed(() => `${visibleStores.value.length} 家`);
const rankingSummaryRows = computed(() => [
  { label: '当前门店', value: currentStoreSummary.value.storeName || '未选择门店' },
  { label: '可见门店', value: visibleStoreCountText.value },
  { label: '排行条数', value: `${statisticStore.rankingRows.length} 条` },
  { label: '统计范围', value: statisticStore.rangeText || '当前周期' },
]);

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshRankings(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  statisticStore.setStoreId(storeId);

  try {
    await statisticStore.loadStatisticBundle(visibleStores.value);
    if (showSuccess) {
      showToast('门店排行已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门店排行加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshRankings();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

function retryLoad(): void {
  void refreshRankings();
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshRankings();
});

onPullDownRefresh(() => {
  void refreshRankings(true);
});
</script>

<template>
  <MerchantPageShell
    title="门店排行"
    subtitle="按可见门店的工作台摘要生成当前排行，并支持下拉刷新"
    :fallback-route="MERCHANT_APP_ROUTES.statistic"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.statistic')"
      title="无法访问门店排行"
      description="当前账号没有查看门店排行页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">门店排行已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ statisticStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')">返回统计首页</button>
        </view>
      </view>

      <SectionCard title="排行范围" :subtitle="statisticStore.rangeText">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">可见门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.visibleStoreCount }} 家</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认当前排行属于当前账号可见门店范围">
        <view class="kv-list">
          <view v-for="item in rankingSummaryRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="门店排行">
        <view v-if="statisticStore.loading && statisticStore.rankingRows.length === 0" class="placeholder-text">门店排行加载中...</view>
        <view v-else-if="statisticStore.error && statisticStore.rankingRows.length === 0" class="state-block">
          <text class="placeholder-text">{{ statisticStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <view v-else-if="statisticStore.rankingRows.length === 0" class="placeholder-text">暂无门店排行数据。</view>
        <view v-else class="ranking-list">
          <view v-for="(item, index) in statisticStore.rankingRows" :key="item.key" class="ranking-row page-panel">
            <text class="ranking-row__index">#{{ index + 1 }}</text>
            <view class="ranking-row__body">
              <text class="ranking-row__name">{{ item.name }}</text>
              <text class="ranking-row__detail">{{ item.detailText }}</text>
            </view>
            <text class="ranking-row__value">{{ item.valueText }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="快捷入口" subtitle="继续查看订单统计、经营总览或重新同步排行">
        <view class="shortcut-grid">
          <button class="ghost-btn shortcut-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.statistic, 'redirect')">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">统计首页</text>
              <text class="shortcut-btn__desc">回到经营概览继续看营收摘要</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.statisticOrders)" @click="navigateTo(MERCHANT_APP_ROUTES.statisticOrders)">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">订单统计</text>
              <text class="shortcut-btn__desc">查看订单状态分布和图表变化</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="retryLoad" @click="retryLoad">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">重新同步</text>
              <text class="shortcut-btn__desc">重新拉取当前账号可见门店排行</text>
            </view>
          </button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.ranking-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.ranking-row {
  display: grid;
  grid-template-columns: 72rpx minmax(0, 1fr) auto;
  gap: 16rpx;
  align-items: center;
  padding: 20rpx;
}

.ranking-row__body {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.ranking-row__index,
.ranking-row__value {
  font-size: 24rpx;
  font-weight: 600;
}

.ranking-row__name {
  font-size: 24rpx;
  color: var(--merchant-text);
}

.ranking-row__detail {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.state-block__action {
  align-self: flex-start;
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
