<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import WorkbenchMetricCard from '@/components/WorkbenchMetricCard.vue';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useBoardStateStore, useMerchantSessionStore } from '@/stores';
import { buildMerchantOperationSections } from '@/utils/merchantOperationNavigation';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast, switchTab } from '@/utils/navigation';
import type { Store } from '@/api';

const boardStore = useBoardStateStore();
const sessionStore = useMerchantSessionStore();
const { currentStoreSummary, visibleStores, currentStore } = useCurrentStoreContext();
const { refreshWorkbench, syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const operationSections = computed(() =>
  buildMerchantOperationSections({
    menuPermissions: sessionStore.session?.menuPermissions || [],
    pagePermissions: sessionStore.session?.pagePermissions || [],
    actionPermissions: sessionStore.session?.actionPermissions || [],
  }),
);

const summaryCards = computed(() => boardStore.overview?.cards || []);
const hasOverviewData = computed(() => summaryCards.value.length > 0);
const lastLoadedText = computed(() => {
  if (!boardStore.lastLoadedAt) {
    return '等待同步';
  }

  return boardStore.lastLoadedAt.replace('T', ' ').slice(0, 16);
});
const overviewPrimaryCards = computed(() => summaryCards.value.slice(0, 2));
const overviewSecondaryCards = computed(() => summaryCards.value.slice(2, 4));
const contextRows = computed(() => [
  { label: '当前门店', value: currentStoreSummary.value.storeName || '未选择门店' },
  { label: '最近同步', value: lastLoadedText.value },
  { label: '可用现场入口', value: `${fieldEntries.value.length} 个` },
  { label: '可用配置入口', value: `${storeEntries.value.length} 个` },
]);
const fieldEntries = computed(() =>
  operationSections.value
    .flatMap((section) => section.entries)
    .filter((entry) => [
      MERCHANT_APP_ROUTES.board,
      MERCHANT_APP_ROUTES.order,
      MERCHANT_APP_ROUTES.cleaning,
      MERCHANT_APP_ROUTES.device,
      MERCHANT_APP_ROUTES.wallet,
      MERCHANT_APP_ROUTES.statistic,
    ].includes(entry.route as never))
    .slice(0, 6),
);

const storeEntries = computed(() =>
  operationSections.value
    .flatMap((section) => section.entries)
    .filter((entry) => [
      MERCHANT_APP_ROUTES.storeBusiness,
      MERCHANT_APP_ROUTES.storeProfile,
      MERCHANT_APP_ROUTES.storeIndex,
      MERCHANT_APP_ROUTES.storePricing,
      MERCHANT_APP_ROUTES.collabVisitors,
      MERCHANT_APP_ROUTES.cleaning,
      MERCHANT_APP_ROUTES.storeRooms,
      MERCHANT_APP_ROUTES.device,
    ].includes(entry.route as never))
    .slice(0, 6),
);

function entryLabel(title: string) {
  return title.slice(0, 4);
}

async function loadWorkbench(): Promise<void> {
  await refreshWorkbench(currentStore.value);
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshWorkbench(store);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '工作台刷新失败');
  }
}

function handleMenuRoute(route: string): void {
  if (
    route === MERCHANT_APP_ROUTES.home
    || route === MERCHANT_APP_ROUTES.board
    || route === MERCHANT_APP_ROUTES.order
    || route === MERCHANT_APP_ROUTES.me
  ) {
    switchTab(route as typeof MERCHANT_APP_ROUTES.home | typeof MERCHANT_APP_ROUTES.me);
    return;
  }

  navigateTo(route);
}

function retryLoad(): void {
  void loadWorkbench().catch((error) => {
    showToast(error instanceof Error ? error.message : '工作台加载失败');
  });
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void loadWorkbench().catch((error) => {
    showToast(error instanceof Error ? error.message : '工作台加载失败');
  });
});

watch(
  () => currentStoreSummary.value.storeId,
  (storeId, previousStoreId) => {
    if (!storeId || storeId === previousStoreId) {
      return;
    }

    void loadWorkbench().catch((error) => {
      showToast(error instanceof Error ? error.message : '工作台刷新失败');
    });
  },
);
</script>

<template>
  <MerchantPageShell title="工作台" subtitle="门店经营、营销和空间管理都从这里进入">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.home')"
      title="无法访问首页"
      description="当前账号没有查看首页工作台的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="boardStore.error && hasOverviewData" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">工作台数据未完全同步</text>
          <text class="soft-alert__desc">{{ boardStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="handleMenuRoute(MERCHANT_APP_ROUTES.board)" @click="handleMenuRoute(MERCHANT_APP_ROUTES.board)">房态看板</button>
        </view>
      </view>

      <view v-if="boardStore.loading && !hasOverviewData" class="state-card page-panel">工作台加载中...</view>
      <view v-else-if="boardStore.error && !hasOverviewData" class="state-card page-panel state-card--block">
        <text class="placeholder-text">{{ boardStore.error }}</text>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新加载</button>
          <button class="ghost-btn" @tap="handleMenuRoute(MERCHANT_APP_ROUTES.board)" @click="handleMenuRoute(MERCHANT_APP_ROUTES.board)">进入房态看板</button>
        </view>
      </view>

      <view class="overview-card page-panel">
        <view class="overview-card__header">
          <view>
            <text class="overview-card__eyebrow">今日经营概览</text>
            <text class="overview-card__store">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="overview-card__date">{{ lastLoadedText }}</view>
        </view>

        <view class="overview-action-row">
          <button class="ghost-btn overview-action-row__button" @tap="retryLoad" @click="retryLoad">刷新概览</button>
          <button class="ghost-btn overview-action-row__button" @tap="handleMenuRoute(MERCHANT_APP_ROUTES.statistic)" @click="handleMenuRoute(MERCHANT_APP_ROUTES.statistic)">营收报表</button>
        </view>

        <view class="headline-grid">
          <view v-for="item in overviewPrimaryCards" :key="item.key" class="headline-metric">
            <text class="headline-metric__value">{{ item.value }}</text>
            <text class="headline-metric__label">{{ item.title }}</text>
            <text class="headline-metric__desc">{{ item.subtitle }}</text>
          </view>
        </view>

        <view class="mini-metric-grid">
          <WorkbenchMetricCard
            v-for="item in overviewSecondaryCards"
            :key="item.key"
            :title="item.title"
            :value="item.value"
            :subtitle="item.subtitle"
            :trend="item.trend"
            :tone="item.tone"
          />
        </view>
      </view>

      <view class="quick-stat-row">
        <view class="quick-stat-card page-panel">
          <text class="quick-stat-card__title">待处理提醒</text>
          <text class="quick-stat-card__value">{{ summaryCards[3]?.value || boardStore.overview?.pendingCountText || '0' }}</text>
          <text class="quick-stat-card__desc">{{ summaryCards[3]?.subtitle || '待支付、待清洁、待跟进提醒' }}</text>
        </view>
        <view class="quick-stat-card page-panel">
          <text class="quick-stat-card__title">在用房间</text>
          <text class="quick-stat-card__value">{{ boardStore.overview?.inUseRoomCountText || '0' }}</text>
          <text class="quick-stat-card__desc">房态与看板状态保持同步</text>
        </view>
      </view>

      <SectionCard title="当前上下文" subtitle="确认当前工作台摘要和入口属于当前门店">
        <view class="kv-list">
          <view v-for="item in contextRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ boardStore.error && hasOverviewData ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <view class="section-card page-panel">
        <view class="section-card__title-row">
          <text class="section-title">现场运营</text>
          <text class="section-desc">工作台、房态、订单、设备、保洁和财务入口</text>
        </view>
        <view v-if="fieldEntries.length === 0" class="placeholder-text">当前账号暂无可用的现场运营入口。</view>
        <view v-else class="merchant-icon-grid">
          <button
            v-for="entry in fieldEntries"
            :key="entry.key"
            class="merchant-icon-item merchant-icon-item--card"
            @tap="handleMenuRoute(entry.route)"
          >
            <LegacyBizIcon :title="entry.title" tone="marketing" />
            <view class="merchant-icon-item__content">
              <text class="merchant-icon-item__label merchant-icon-item__label--strong">{{ entry.title }}</text>
              <text class="merchant-icon-item__desc">{{ entry.description }}</text>
            </view>
          </button>
        </view>
      </view>

      <view class="section-card page-panel">
        <view class="section-card__title-row">
          <text class="section-title">门店配置</text>
          <text class="section-desc">门店资料、营业状态、房间配置和客户维护入口</text>
        </view>
        <view v-if="storeEntries.length === 0" class="placeholder-text">当前账号暂无可用的门店配置入口。</view>
        <view v-else class="merchant-icon-grid">
          <button
            v-for="entry in storeEntries"
            :key="entry.key"
            class="merchant-icon-item merchant-icon-item--card"
            @tap="handleMenuRoute(entry.route)"
          >
            <LegacyBizIcon :title="entry.title" tone="store" />
            <view class="merchant-icon-item__content">
              <text class="merchant-icon-item__label merchant-icon-item__label--strong">{{ entry.title }}</text>
              <text class="merchant-icon-item__desc">{{ entry.description }}</text>
            </view>
          </button>
        </view>
      </view>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.overview-card {
  padding: 28rpx 24rpx 26rpx;
}

.overview-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16rpx;
}

.overview-card__eyebrow,
.overview-card__store {
  display: block;
}

.overview-card__eyebrow {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.overview-card__store {
  margin-top: 8rpx;
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.overview-card__date {
  min-height: 56rpx;
  padding: 0 20rpx;
  border-radius: 999rpx;
  border: 1rpx solid var(--merchant-border);
  background: rgba(255, 255, 255, 0.82);
  display: inline-flex;
  align-items: center;
  color: var(--merchant-muted);
  font-size: 22rpx;
}

.overview-action-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
  margin-top: 20rpx;
}

.overview-action-row__button {
  min-height: 74rpx;
  font-size: 24rpx;
}

.headline-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20rpx;
  margin-top: 26rpx;
}

.headline-metric {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10rpx;
  text-align: center;
}

.headline-metric__value {
  font-size: 62rpx;
  font-weight: 700;
  color: var(--merchant-primary);
}

.headline-metric__label {
  font-size: 24rpx;
  font-weight: 700;
  color: #545454;
}

.headline-metric__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.mini-metric-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20rpx;
  margin-top: 26rpx;
}

.quick-stat-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18rpx;
}

.quick-stat-card {
  min-height: 164rpx;
  padding: 24rpx;
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  background: linear-gradient(180deg, rgba(255, 248, 240, 0.98) 0%, #ffffff 100%);
}

.quick-stat-card__title {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.quick-stat-card__value {
  font-size: 52rpx;
  font-weight: 800;
  color: var(--merchant-primary-strong);
}

.quick-stat-card__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.state-card {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 28rpx 24rpx;
}

.state-card--block {
  align-items: flex-start;
}

.section-card {
  padding: 28rpx 24rpx 24rpx;
}

.section-card__title-row {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.merchant-icon-item--card {
  width: 100%;
  min-height: 144rpx;
  padding: 20rpx 18rpx;
  border-radius: 24rpx;
  border: 1rpx solid rgba(255, 155, 37, 0.14);
  background: linear-gradient(180deg, rgba(255, 251, 247, 0.98) 0%, #ffffff 100%);
  box-shadow: var(--merchant-shadow-soft);
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 16rpx;
  text-align: left;
}

.merchant-icon-item__content {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.merchant-icon-item__label--strong {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.merchant-icon-item__desc {
  font-size: 20rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}
</style>
