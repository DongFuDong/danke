<script setup lang="ts">
import { computed, onMounted, reactive, watch } from 'vue';
import { onShow } from '@dcloudio/uni-app';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import MerchantOrderCardPanel from '@/components/MerchantOrderCard.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useMerchantOrderStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast, switchTab } from '@/utils/navigation';
import type { Store } from '@/api';
import type { MerchantOrderCard } from '@/types';

const orderStore = useMerchantOrderStateStore();
const { currentStoreSummary, visibleStores, currentStore } = useCurrentStoreContext();
const { refreshOrders, syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();

const searchForm = reactive({
  keyword: '',
});

const statusOptions = [
  { label: '全部', value: '' },
  { label: '待支付', value: 'PENDING_PAYMENT' },
  { label: '待使用', value: 'WAIT_USE' },
  { label: '使用中', value: 'IN_USE' },
  { label: '已完成', value: 'COMPLETED' },
  { label: '已取消', value: 'CANCELLED' },
];

const currentPage = computed(() => Number(orderStore.meta.current_page || 1));
const totalPages = computed(() => Math.max(1, Number(orderStore.meta.total_pages || 1)));
const totalOrders = computed(() => Number(orderStore.meta.total || orderStore.items.length || 0));
const hasActiveFilters = computed(() => Boolean(orderStore.status || searchForm.keyword.trim()));
const hasOrderItems = computed(() => orderStore.items.length > 0);
const hasStaleOrders = computed(() => Boolean(orderStore.error) && hasOrderItems.value);
const activeStatusLabel = computed(() =>
  statusOptions.find((item) => item.value === orderStore.status)?.label || '全部',
);
const lastLoadedText = computed(() => {
  if (!orderStore.lastLoadedAt) {
    return '等待同步';
  }

  return orderStore.lastLoadedAt.replace('T', ' ').slice(0, 16);
});
const overviewCards = computed(() => [
  {
    key: 'pending',
    label: '待处理',
    value: `${orderStore.pendingCount} 单`,
    hint: '待支付 / 待使用',
  },
  {
    key: 'total',
    label: '订单总数',
    value: `${totalOrders.value} 单`,
    hint: `当前筛选：${activeStatusLabel.value}`,
  },
  {
    key: 'current',
    label: '本页展示',
    value: `${orderStore.items.length} 单`,
    hint: searchForm.keyword.trim() ? `关键字：${searchForm.keyword.trim()}` : '未设置关键字',
  },
  {
    key: 'page',
    label: '分页进度',
    value: `${currentPage.value} / ${totalPages.value}`,
    hint: '支持继续翻页查看',
  },
]);
const quickActions = computed(() => [
  {
    key: 'board',
    label: '房态看板',
    desc: '回到现场房态继续跟单、开门和查看占用',
    handler: openBoard,
  },
  {
    key: 'retry',
    label: '同步订单',
    desc: hasStaleOrders.value ? '重新拉取订单数据，解决当前同步异常' : '主动刷新当前门店订单与支付状态',
    handler: retryLoad,
  },
  {
    key: 'reset',
    label: hasActiveFilters.value ? '清空筛选' : '订单筛选',
    desc: hasActiveFilters.value ? '移除关键字和状态限制，回到全量订单视图' : '按状态、手机号和订单号快速缩小范围',
    handler: hasActiveFilters.value ? resetFilters : () => {},
    disabled: !hasActiveFilters.value,
  },
]);
const listSummaryText = computed(() => {
  const keyword = searchForm.keyword.trim();
  if (keyword) {
    return `当前按“${keyword}”搜索，状态筛选：${activeStatusLabel.value}`;
  }

  return `当前状态：${activeStatusLabel.value}，共 ${totalOrders.value} 单`;
});
const contextRows = computed(() => [
  {
    label: '当前门店',
    value: currentStoreSummary.value.storeName || '未选择门店',
  },
  {
    label: '状态筛选',
    value: activeStatusLabel.value,
  },
  {
    label: '关键字',
    value: searchForm.keyword.trim() || '未设置',
  },
  {
    label: '同步状态',
    value: hasStaleOrders.value ? '已回显，但同步异常' : `最近同步 ${lastLoadedText.value}`,
  },
]);

async function loadOrders(): Promise<void> {
  await refreshOrders(currentStore.value);
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshOrders(store);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '订单刷新失败');
  }
}

async function applyStatus(status: string): Promise<void> {
  orderStore.setStatus(status);
  try {
    await loadOrders();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '订单筛选失败');
  }
}

async function applyKeyword(): Promise<void> {
  orderStore.setKeyword(searchForm.keyword.trim());
  try {
    await loadOrders();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '订单搜索失败');
  }
}

async function resetFilters(): Promise<void> {
  searchForm.keyword = '';
  orderStore.resetFilters();
  try {
    await loadOrders();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '重置筛选失败');
  }
}

async function changePage(step: -1 | 1): Promise<void> {
  const targetPage = currentPage.value + step;

  if (targetPage < 1 || targetPage > totalPages.value) {
    return;
  }

  orderStore.setPage(targetPage);
  try {
    await loadOrders();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '分页加载失败');
  }
}

function retryLoad(): void {
  void loadOrders().catch((error) => {
    showToast(error instanceof Error ? error.message : '订单加载失败');
  });
}

function openBoard(): void {
  switchTab(MERCHANT_APP_ROUTES.board);
}

function openDetail(item: MerchantOrderCard): void {
  navigateTo(item.detailRoute);
}

onShow(() => {
  if (!searchForm.keyword && orderStore.keyword) {
    searchForm.keyword = orderStore.keyword;
  }

  void loadOrders().catch((error) => {
    showToast(error instanceof Error ? error.message : '订单加载失败');
  });
});

watch(
  () => currentStoreSummary.value.storeId,
  (storeId, previousStoreId) => {
    if (!storeId || storeId === previousStoreId) {
      return;
    }

    void loadOrders().catch((error) => {
      showToast(error instanceof Error ? error.message : '订单加载失败');
    });
  },
);
</script>

<template>
  <MerchantPageShell title="订单管理" subtitle="按当前门店查看订单、支付状态和处理入口">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.order')"
      title="无法访问订单页"
      description="当前账号没有查看订单页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view class="overview-panel page-panel">
        <view class="overview-panel__head">
          <view class="overview-panel__brand">
            <LegacyBizIcon title="订单" tone="finance" :size="88" />
            <view class="overview-panel__copy">
              <text class="overview-panel__title">{{ currentStoreSummary.storeName || '订单中心' }}</text>
              <text class="overview-panel__desc">同步查看当前门店订单状态、支付进度和现场处理入口</text>
            </view>
          </view>
          <view class="overview-panel__sync">
            <text class="overview-panel__sync-label">最近同步</text>
            <text class="overview-panel__sync-value">{{ lastLoadedText }}</text>
          </view>
        </view>

        <view class="overview-grid">
          <view v-for="item in overviewCards" :key="item.key" class="overview-stat">
            <text class="overview-stat__label">{{ item.label }}</text>
            <text class="overview-stat__value">{{ item.value }}</text>
            <text class="overview-stat__hint">{{ item.hint }}</text>
          </view>
        </view>

        <view class="overview-action-row">
          <button class="ghost-btn" @tap="openBoard">查看房态看板</button>
          <button class="ghost-btn" @tap="retryLoad">重新同步订单</button>
        </view>
      </view>

      <view v-if="hasStaleOrders" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">订单列表已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ orderStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="openBoard">先去房态看板</button>
        </view>
      </view>

      <view class="filter-panel page-panel">
        <view class="filter-panel__head">
          <view class="filter-panel__title-row">
            <text class="section-title">状态筛选</text>
            <text class="section-desc">支持按订单状态、手机号、订单号快速过滤</text>
          </view>
          <button class="text-btn filter-panel__reset" @tap="resetFilters">重置</button>
        </view>

        <view class="chip-list">
          <view
            v-for="item in statusOptions"
            :key="item.value || 'all-status'"
            class="chip"
            :class="{ 'chip--active': orderStore.status === item.value }"
            @tap="applyStatus(item.value)"
          >
            {{ item.label }}
          </view>
        </view>

        <view class="search-row">
          <input
            v-model="searchForm.keyword"
            class="search-input"
            placeholder="请输入订单号或手机号"
            confirm-type="search"
            @confirm="applyKeyword"
          />
          <button class="search-btn" @tap="applyKeyword">搜索</button>
        </view>
      </view>

      <view class="list-head">
        <view class="list-head__copy">
          <text class="section-title">订单列表</text>
          <text class="section-desc">{{ listSummaryText }}</text>
        </view>
        <text class="list-head__count">{{ orderStore.items.length }} / {{ totalOrders }}</text>
      </view>

      <SectionCard title="现场入口" subtitle="订单页常用跳转与当前视角的快速处理">
        <view class="shortcut-grid">
          <button
            v-for="item in quickActions"
            :key="item.key"
            class="ghost-btn shortcut-btn"
            :disabled="item.disabled"
            @tap="item.handler"
            @click="item.handler"
          >
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">{{ item.label }}</text>
              <text class="shortcut-btn__desc">{{ item.desc }}</text>
            </view>
          </button>
        </view>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认当前订单列表属于哪家门店、哪组筛选条件">
        <view class="kv-list">
          <view v-for="item in contextRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <view v-if="orderStore.loading" class="state-panel page-panel">订单加载中...</view>
      <view v-else-if="orderStore.error && !hasOrderItems" class="state-panel page-panel state-block">
        <text>{{ orderStore.error }}</text>
        <view class="state-block__actions">
          <button class="ghost-btn" @tap="retryLoad">重新加载</button>
          <button class="ghost-btn" @tap="openBoard">查看房态</button>
        </view>
      </view>
      <view v-else-if="orderStore.items.length === 0" class="state-panel page-panel state-block">
        <text>当前条件下暂无订单。</text>
        <view class="state-block__actions">
          <button v-if="hasActiveFilters" class="ghost-btn" @tap="resetFilters">清空筛选</button>
          <button v-else class="ghost-btn" @tap="retryLoad">刷新订单</button>
        </view>
      </view>
      <view v-else class="card-list">
        <MerchantOrderCardPanel v-for="item in orderStore.items" :key="item.orderNo" :item="item" @open="openDetail" />
      </view>

      <view class="pager-row">
        <button class="pager-btn" :disabled="currentPage <= 1" @tap="changePage(-1)">上一页</button>
        <view class="pager-info">
          <text class="pager-info__value">第 {{ currentPage }} / {{ totalPages }} 页</text>
          <text class="pager-info__hint">共 {{ totalOrders }} 单</text>
        </view>
        <button class="pager-btn" :disabled="currentPage >= totalPages" @tap="changePage(1)">下一页</button>
      </view>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.overview-panel,
.filter-panel,
.state-panel {
  display: flex;
  flex-direction: column;
  gap: 22rpx;
  padding: 28rpx 24rpx;
}

.overview-panel {
  background: linear-gradient(180deg, rgba(255, 247, 239, 0.98) 0%, rgba(255, 255, 255, 0.98) 100%);
}

.overview-panel__head,
.filter-panel__head,
.list-head {
  display: flex;
  justify-content: space-between;
  gap: 20rpx;
}

.overview-panel__head,
.list-head {
  align-items: flex-start;
}

.overview-panel__brand,
.overview-panel__copy,
.overview-panel__sync,
.filter-panel__title-row,
.list-head__copy {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.overview-panel__brand {
  flex: 1;
  min-width: 0;
  flex-direction: row;
  align-items: center;
  gap: 18rpx;
}

.overview-panel__copy {
  min-width: 0;
}

.overview-panel__title {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.overview-panel__desc {
  font-size: 24rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
}

.overview-panel__sync {
  align-items: flex-end;
  justify-content: center;
  min-width: 160rpx;
  text-align: right;
}

.overview-panel__sync-label,
.overview-stat__label,
.overview-stat__hint,
.state-panel {
  color: var(--merchant-muted);
}

.overview-panel__sync-label {
  font-size: 22rpx;
}

.overview-panel__sync-value {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.overview-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.overview-action-row,
.state-block__actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.overview-stat {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  min-height: 150rpx;
  padding: 20rpx 18rpx;
  border-radius: 24rpx;
  background: rgba(255, 252, 248, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.overview-stat__label,
.overview-stat__hint {
  font-size: 22rpx;
}

.overview-stat__value {
  font-size: 32rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.filter-panel__head {
  align-items: center;
}

.filter-panel__title-row {
  flex: 1;
  min-width: 0;
}

.filter-panel__reset {
  flex-shrink: 0;
}

.chip-list {
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx;
}

.chip {
  padding: 12rpx 20rpx;
  border-radius: 999rpx;
  border: 1rpx solid var(--merchant-border);
  background: #fff;
  color: var(--merchant-text);
  font-size: 24rpx;
  font-weight: 600;
}

.chip--active {
  border-color: rgba(255, 138, 25, 0.22);
  background: var(--merchant-primary-soft);
  color: var(--merchant-primary);
}

.search-row {
  display: flex;
  gap: 16rpx;
}

.search-input {
  flex: 1;
  min-height: 88rpx;
  padding: 0 24rpx;
  border: 1rpx solid var(--merchant-border);
  border-radius: 22rpx;
  background: rgba(255, 255, 255, 0.98);
  font-size: 26rpx;
}

.search-btn,
.pager-btn {
  min-height: 88rpx;
  border-radius: 22rpx;
  background: #fff;
  border: 1rpx solid var(--merchant-border);
  color: var(--merchant-text-strong);
  font-size: 24rpx;
  font-weight: 700;
}

.list-head__count {
  font-size: 34rpx;
  color: var(--merchant-text-strong);
  font-weight: 700;
  text-align: right;
}

.state-panel {
  align-items: center;
  justify-content: center;
  min-height: 180rpx;
  font-size: 24rpx;
}

.card-list {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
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

.state-block {
  align-items: flex-start;
}

.pager-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
  gap: 16rpx;
  align-items: center;
}

.pager-info {
  display: flex;
  min-width: 170rpx;
  flex-direction: column;
  align-items: center;
  gap: 6rpx;
}

.pager-info__value {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.pager-info__hint {
  font-size: 22rpx;
  color: var(--merchant-muted);
}
</style>
