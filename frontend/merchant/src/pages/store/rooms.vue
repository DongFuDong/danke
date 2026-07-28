<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import BoardRoomCardPanel from '@/components/BoardRoomCard.vue';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreModuleTabs from '@/components/StoreModuleTabs.vue';
import StoreSubpageHero from '@/components/StoreSubpageHero.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useStoreConfigStateStore } from '@/stores';
import { toBoardRoomCard } from '@/types';
import { buildBoardDetailRoute, MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, redirectTo, showToast, switchTab } from '@/utils/navigation';
import type { Store } from '@/api';

const storeConfigStore = useStoreConfigStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const filters = reactive({
  categoryId: 'all',
});

const categoryOptions = computed(() => [
  { key: 'all', label: '全部房型' },
  ...storeConfigStore.roomCategories.map((item) => ({
    key: String(item.categoryId ?? item.category_id ?? item.id ?? ''),
    label: item.categoryName || item.category_name || item.cateName || item.cate_name || '未命名房型',
  })),
].filter((item, index, list) => item.key && list.findIndex((candidate) => candidate.key === item.key) === index));

const selectedCategoryLabel = computed(() =>
  categoryOptions.value.find((item) => item.key === filters.categoryId)?.label || '全部房型',
);

const filteredRawRooms = computed(() => {
  if (filters.categoryId === 'all') {
    return storeConfigStore.rawRooms;
  }

  return storeConfigStore.rawRooms.filter((room) =>
    String(room.categoryId ?? room.category_id ?? '') === filters.categoryId,
  );
});

const roomStateTags = computed(() => {
  const stateCountMap = new Map<string, number>();

  filteredRawRooms.value.forEach((room) => {
    const stateText = room.roomStateText || room.room_state_text || '未知状态';
    stateCountMap.set(stateText, (stateCountMap.get(stateText) || 0) + 1);
  });

  return Array.from(stateCountMap.entries()).map(([key, count]) => `${key} ${count}`);
});

const roomCards = computed(() =>
  filteredRawRooms.value.map((room) =>
    toBoardRoomCard({
      id: room.id ?? room.roomId ?? room.room_id,
      room_id: room.room_id ?? room.roomId ?? room.id,
      room_name: room.room_name,
      carportName: room.carportName || room.roomName || room.room_name,
      status: String(room.roomState || room.room_state || ''),
      status_text: room.roomStateText || room.room_state_text || '',
      statusText: room.roomStateText || room.room_state_text || '',
      categoryName: room.categoryName || room.cateName || '',
      orderNo: '',
      orderId: null,
      reservationNo: '',
      available_actions: room.availableActions || [],
      legacy: {
        id: room.id ?? room.roomId ?? room.room_id,
        carportId: room.id ?? room.roomId ?? room.room_id,
        carportName: room.carportName || room.roomName || room.room_name,
        status: String(room.roomState || room.room_state || ''),
        statusText: room.roomStateText || room.room_state_text || '',
        categoryName: room.categoryName || room.cateName || '',
        orderNo: '',
        orderId: null,
        reservationNo: '',
      },
    }),
  ),
);
const hasRoomData = computed(() => roomCards.value.length > 0);
const hasPartialSyncError = computed(() => Boolean(storeConfigStore.error) && hasRoomData.value);

const roomSummaryRows = computed(() => {
  const source = filteredRawRooms.value;
  const stateCountMap = new Map<string, number>();

  source.forEach((room) => {
    const stateText = room.roomStateText || room.room_state_text || '未知状态';
    stateCountMap.set(stateText, (stateCountMap.get(stateText) || 0) + 1);
  });

  return [
    {
      label: '当前门店',
      value: currentStoreSummary.value.storeName || '未选择门店',
    },
    {
      label: '房间数量',
      value: `${source.length} 间`,
    },
    {
      label: '房型数量',
      value: `${categoryOptions.value.length > 0 ? categoryOptions.value.length - 1 : 0} 类`,
    },
    {
      label: '状态摘要',
      value: Array.from(stateCountMap.entries()).map(([key, count]) => `${key} ${count}`).join(' / ') || '暂无房间状态',
    },
  ];
});

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshRooms(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  if (storeConfigStore.loading && storeConfigStore.storeId === storeId) {
    stopPullRefresh();
    return;
  }

  storeConfigStore.setStoreId(storeId);

  try {
    await storeConfigStore.loadStoreBundle(storeId);
    if (showSuccess) {
      showToast('房间列表已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '房间列表加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    filters.categoryId = 'all';
    await refreshRooms();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

function openRoom(item: { id: string }): void {
  navigateTo(buildBoardDetailRoute(item.id));
}

function retryLoad(): void {
  void refreshRooms();
}

function goToStoreOverview(): void {
  redirectTo(MERCHANT_APP_ROUTES.storeIndex);
}

function goToBoardTab(): void {
  switchTab(MERCHANT_APP_ROUTES.board);
}

watch(
  () => currentStoreSummary.value.storeId,
  (storeId, previousStoreId) => {
    if (!storeId || storeId === previousStoreId) {
      return;
    }

    filters.categoryId = 'all';
    void refreshRooms();
  },
);

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshRooms();
});

onPullDownRefresh(() => {
  void refreshRooms(true);
});

</script>

<template>
  <MerchantPageShell
    title="房间列表"
    subtitle="房型筛选、房间状态摘要和详情入口统一绑定当前门店"
    :fallback-route="MERCHANT_APP_ROUTES.storeIndex"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.store')"
      title="无法访问房间列表"
      description="当前账号没有查看房间列表页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <StoreModuleTabs />

      <StoreSubpageHero
        icon-title="房间"
        :title="currentStoreSummary.storeName || '房间列表'"
        description="统一查看当前门店房间分布、房型筛选与房态详情入口"
        :cards="roomSummaryRows.slice(0, 3).map((item, index) => ({ key: `${index}-${item.label}`, label: item.label, value: item.value }))"
      >
        <template #aside>
          <text class="overview-panel__category">{{ selectedCategoryLabel }}</text>
        </template>
        <template #after>
          <view class="overview-tag-list">
            <text v-for="item in roomStateTags" :key="item" class="overview-tag">{{ item }}</text>
          </view>
        </template>
        <template #actions>
          <view class="shortcut-grid">
            <button class="ghost-btn shortcut-btn" @tap="refreshRooms(true)" @click="refreshRooms(true)">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">刷新房间</text>
                <text class="shortcut-btn__desc">重新同步房间列表和房态摘要</text>
              </view>
            </button>
            <button class="ghost-btn shortcut-btn" @tap="goToStoreOverview" @click="goToStoreOverview">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">返回总览</text>
                <text class="shortcut-btn__desc">回到门店配置总览继续查看其他模块</text>
              </view>
            </button>
            <button class="ghost-btn shortcut-btn" @tap="goToBoardTab" @click="goToBoardTab">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">进入房态看板</text>
                <text class="shortcut-btn__desc">切换到门店现场房态视角继续处理</text>
              </view>
            </button>
          </view>
        </template>
      </StoreSubpageHero>

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">房间列表已回显，但部分数据同步失败</text>
          <text class="soft-alert__desc">{{ storeConfigStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshRooms(true)" @click="refreshRooms(true)">重新同步</button>
          <button class="ghost-btn" @tap="goToStoreOverview" @click="goToStoreOverview">返回总览</button>
        </view>
      </view>

      <SectionCard title="房间总览" subtitle="当前门店房间和房型摘要">
        <view class="kv-list">
          <view v-for="item in roomSummaryRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认本页房间清单属于当前门店与当前房型筛选">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">房型筛选</text>
            <text class="kv-row__value">{{ selectedCategoryLabel }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="房型筛选" subtitle="按当前门店房型快速过滤房间列表">
        <view class="filter-grid">
          <button
            v-for="item in categoryOptions"
            :key="item.key"
            class="ghost-btn"
            :class="{ 'ghost-btn--active': filters.categoryId === item.key }"
            @tap="filters.categoryId = item.key"
          >
            {{ item.label }}
          </button>
        </view>
      </SectionCard>

      <SectionCard title="房间列表">
        <view v-if="storeConfigStore.loading" class="state-panel">房间列表加载中...</view>
        <view v-else-if="storeConfigStore.error && !hasRoomData" class="state-block">
          <text class="state-panel">{{ storeConfigStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <view v-else-if="roomCards.length === 0" class="state-panel">当前筛选条件下暂无房间数据。</view>
        <view v-else class="card-list">
          <BoardRoomCardPanel v-for="item in roomCards" :key="item.id" :item="item" @open="openRoom" />
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.state-panel {
  font-size: 24rpx;
  color: var(--merchant-muted);
}

.overview-panel__category,
.overview-tag {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 52rpx;
  padding: 0 18rpx;
  border-radius: 999rpx;
  background: rgba(255, 245, 236, 0.98);
  color: var(--merchant-primary);
  font-size: 22rpx;
  font-weight: 600;
}

.overview-tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}

.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.filter-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx;
}

.ghost-btn--active {
  border-color: rgba(255, 138, 25, 0.22);
  background: rgba(255, 244, 227, 0.96);
  color: var(--merchant-primary);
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
</style>
