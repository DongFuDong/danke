<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { onShow } from '@dcloudio/uni-app';
import BoardRoomCardPanel from '@/components/BoardRoomCard.vue';
import DeviceActionPanel from '@/components/DeviceActionPanel.vue';
import SectionCard from '@/components/SectionCard.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useBoardStateStore, useDeviceStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import type { Store } from '@/api';

const boardStore = useBoardStateStore();
const deviceStore = useDeviceStateStore();
const { currentStoreSummary, visibleStores, currentStore } = useCurrentStoreContext();
const { refreshBoard, syncStore } = useMerchantOperationContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();
const lastMonitorLoadedAt = ref('');
const hasBootstrapped = ref(false);

const statusOptions = [
  { label: '全部', value: '' },
  { label: '空闲中', value: 'IDLE' },
  { label: '使用中', value: 'IN_USE' },
  { label: '打扫中', value: 'WAIT_CLEAN' },
  { label: '维修中', value: 'MAINTENANCE' },
];

const categoryOptions = computed(() => [
  { label: '全部', value: '' },
  ...boardStore.categories.map((item) => ({
    label: item.categoryName || item.cateName || '未分类',
    value: String(item.categoryId || item.category_id || item.id || ''),
  })),
]);

const boardActions = computed(() => {
  const actions = ['门锁', '窗帘', '灯光', '插座'];
  return hasActionPermission('device.public.operate') ? actions : [];
});

const publicMonitorCards = computed(() =>
  deviceStore.monitorStreams.slice(0, 4).map((item, index) => ({
    ...item,
    previewLabel: item.title?.slice(0, 2) || `监控${index + 1}`,
    statusLabel: item.streamUrl ? '在线可看' : '待配置',
    statusTone: item.streamUrl ? 'success' : 'warning',
    roomLabel: item.roomName && item.roomName !== '未绑定房间' ? item.roomName : '公共区域',
    serialLabel: item.deviceSerial || '未配置序列号',
    channelLabel: item.channelNo ? `通道 ${item.channelNo}` : '默认通道',
    providerLabel: item.providerText || '海康国标',
    actionLabel: item.streamUrl ? '实时查看' : '前往配置',
    badgeLabel: item.streamUrl ? 'LIVE' : 'SETUP',
  })),
);

const monitorSummary = computed(() => {
  const total = publicMonitorCards.value.length;
  const online = publicMonitorCards.value.filter((item) => Boolean(item.streamUrl)).length;
  return {
    total,
    online,
    refreshedAt: formatClock(lastMonitorLoadedAt.value),
  };
});

const roomStats = computed(() => {
  const rooms = boardStore.rooms;
  return {
    total: rooms.length,
    inUse: rooms.filter((item) => item.roomState.toUpperCase() === 'IN_USE').length,
    cleaning: rooms.filter((item) => ['WAIT_CLEAN', 'CLEANING', 'PENDING_CLEANING'].includes(item.roomState.toUpperCase())).length,
  };
});
const hasRoomData = computed(() => boardStore.rooms.length > 0);
const hasBoardData = computed(() => hasRoomData.value || publicMonitorCards.value.length > 0);
const hasPartialSyncError = computed(() => Boolean(boardStore.error || deviceStore.error) && hasBoardData.value);
const filterSummaryText = computed(() => {
  const categoryLabel = categoryOptions.value.find((item) => item.value === boardStore.selectedCategoryId)?.label || '全部';
  const statusLabel = statusOptions.find((item) => item.value === boardStore.selectedStatus)?.label || '全部';
  return `${categoryLabel} / ${statusLabel}`;
});

async function loadBoard(): Promise<void> {
  await refreshBoard(currentStore.value);

  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  deviceStore.setContext(storeId);
  await deviceStore.loadStoreDevices().catch(() => {
    // Public monitor block is a soft enhancement for the board page.
  });
  lastMonitorLoadedAt.value = new Date().toISOString();
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshBoard(store);
    deviceStore.setContext(String(store.storeId || store.store_id || store.id || ''));
    await deviceStore.loadStoreDevices().catch(() => {
      // Ignore monitor list loading errors on store switch.
    });
    lastMonitorLoadedAt.value = new Date().toISOString();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '房态刷新失败');
  }
}

async function applyCategory(categoryId: string): Promise<void> {
  boardStore.setCategory(categoryId);
  try {
    await boardStore.loadRooms(String(currentStore.value?.storeId || currentStore.value?.store_id || currentStore.value?.id || ''));
  } catch (error) {
    showToast(error instanceof Error ? error.message : '房态筛选失败');
  }
}

async function applyStatus(status: string): Promise<void> {
  boardStore.setStatus(status);
  try {
    await boardStore.loadRooms(String(currentStore.value?.storeId || currentStore.value?.store_id || currentStore.value?.id || ''));
  } catch (error) {
    showToast(error instanceof Error ? error.message : '房态筛选失败');
  }
}

function openDetail(roomId: string): void {
  navigateTo(`/pages/board/detail?room_id=${encodeURIComponent(roomId)}`);
}

function openPublicMonitor(id: string, name?: string): void {
  const query = name ? `?id=${encodeURIComponent(id)}&name=${encodeURIComponent(name)}` : `?id=${encodeURIComponent(id)}`;
  navigateTo(`${MERCHANT_APP_ROUTES.deviceMonitorView}${query}`);
}

function openVideoDevicePage(): void {
  navigateTo(MERCHANT_APP_ROUTES.deviceVideo);
}

function openStoreRooms(): void {
  navigateTo(MERCHANT_APP_ROUTES.storeRooms);
}

function openStoreIndex(): void {
  navigateTo(MERCHANT_APP_ROUTES.storeIndex);
}

function retryLoad(): void {
  void loadBoard().catch((error) => {
    showToast(error instanceof Error ? error.message : '房态刷新失败');
  });
}

function formatClock(value: string): string {
  if (!value) {
    return '--:--';
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return '--:--';
  }

  return date.toLocaleTimeString('zh-CN', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  });
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void loadBoard().catch((error) => {
    showToast(error instanceof Error ? error.message : '房态加载失败');
  });
});

watch(
  () => currentStoreSummary.value.storeId,
  (storeId, previousStoreId) => {
    if (!storeId || storeId === previousStoreId) {
      return;
    }

    void loadBoard().catch((error) => {
      showToast(error instanceof Error ? error.message : '房态刷新失败');
    });
  },
);
</script>

<template>
  <MerchantPageShell title="房态看板" subtitle="按门店查看房间状态和可执行动作">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.board')"
      title="无法访问房态看板"
      description="当前账号没有查看房态页面的权限。"
    />

    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">房态或监控数据已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ boardStore.error || deviceStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="openVideoDevicePage" @click="openVideoDevicePage">监控设备</button>
        </view>
      </view>

      <view class="summary-strip page-panel">
        <view class="summary-strip__item">
          <text class="summary-strip__label">房间数量</text>
          <text class="summary-strip__value">{{ roomStats.total }}</text>
        </view>
        <view class="summary-strip__item">
          <text class="summary-strip__label">使用中</text>
          <text class="summary-strip__value">{{ roomStats.inUse }}</text>
        </view>
        <view class="summary-strip__item">
          <text class="summary-strip__label">打扫中</text>
          <text class="summary-strip__value">{{ roomStats.cleaning }}</text>
        </view>
      </view>

      <SectionCard title="当前上下文" subtitle="确认房态、监控和筛选都绑定到当前门店">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '当前门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">筛选条件</text>
            <text class="kv-row__value">{{ filterSummaryText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">监控接入</text>
            <text class="kv-row__value">{{ monitorSummary.online }} / {{ monitorSummary.total }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <view class="filter-panel page-panel">
        <view class="filter-panel__title-row">
          <text class="section-title">房间分类</text>
          <text class="section-desc">切换分类后自动刷新房态</text>
        </view>

        <view class="category-strip">
          <view
            v-for="item in categoryOptions.slice(0, 6)"
            :key="item.value || 'all-category'"
            class="category-strip__item"
            :class="{ 'category-strip__item--active': boardStore.selectedCategoryId === item.value }"
            @tap="applyCategory(item.value)"
          >
            {{ item.label }}
          </view>
        </view>

        <view class="filter-panel__title-row">
          <text class="section-title">状态筛选</text>
          <text class="section-desc">颜色和数据以服务端最新状态为准</text>
        </view>

        <view class="chip-list">
          <view
            v-for="item in statusOptions"
            :key="item.value || 'all-status'"
            class="chip"
            :class="{ 'chip--active': boardStore.selectedStatus === item.value }"
            @tap="applyStatus(item.value)"
          >
            {{ item.label }}
          </view>
        </view>
      </view>

      <view v-if="boardStore.loading && !hasRoomData" class="state-panel page-panel">房态加载中...</view>
      <view v-else-if="boardStore.error && !hasRoomData" class="state-panel page-panel">{{ boardStore.error }}</view>
      <view v-else-if="boardStore.rooms.length === 0" class="state-panel page-panel state-panel--block">
        <text>当前门店暂无房态数据。</text>
        <view class="state-panel__actions">
          <button class="ghost-btn" @tap="openStoreRooms" @click="openStoreRooms">查看房间列表</button>
          <button class="ghost-btn" @tap="openStoreIndex" @click="openStoreIndex">门店配置</button>
        </view>
      </view>
      <view v-else class="card-grid">
        <BoardRoomCardPanel
          v-for="item in boardStore.rooms"
          :key="item.id"
          :item="item"
          @open="openDetail(item.id)"
        />
      </view>

      <DeviceActionPanel
        v-if="boardActions.length > 0"
        :actions="boardActions"
        title="公区设备"
      />

      <SectionCard title="公共区域监控" subtitle="可直接查看实时画面，也可进入监控设备页继续配置">
        <view v-if="deviceStore.loading && publicMonitorCards.length === 0" class="state-panel">监控画面加载中...</view>
        <view v-else-if="publicMonitorCards.length === 0" class="monitor-empty">
          <text class="state-panel">当前门店暂无公共区域监控，可前往监控设备页配置。</text>
          <button class="ghost-btn monitor-empty__button" @tap="openVideoDevicePage" @click="openVideoDevicePage">前往监控设备</button>
        </view>
        <view v-else class="monitor-panel">
          <view class="monitor-toolbar">
            <view class="monitor-toolbar__meta">
              <text class="monitor-toolbar__title">已接入 {{ monitorSummary.online }} / {{ monitorSummary.total }} 路监控</text>
              <text class="monitor-toolbar__time">最近刷新 {{ monitorSummary.refreshedAt }}</text>
            </view>
            <button class="ghost-btn monitor-toolbar__button" @tap="openVideoDevicePage" @click="openVideoDevicePage">
              监控设备
            </button>
          </view>

          <view class="monitor-grid">
            <view
              v-for="item in publicMonitorCards"
              :key="item.id"
              class="monitor-card page-panel"
            >
              <view class="monitor-card__preview" @tap="openPublicMonitor(item.id, item.title)" @click="openPublicMonitor(item.id, item.title)">
                <view class="monitor-card__preview-badge">
                  <text class="monitor-card__preview-badge-text">{{ item.badgeLabel }}</text>
                </view>
                <text class="status-tag monitor-card__status" :class="`status-tag--${item.statusTone}`">{{ item.statusLabel }}</text>
                <view class="monitor-card__preview-center">
                  <text class="monitor-card__preview-label">{{ item.previewLabel }}</text>
                  <text class="monitor-card__preview-meta">{{ item.providerLabel }}</text>
                </view>
                <view class="monitor-card__preview-footer">
                  <text class="monitor-card__preview-footer-text">{{ item.roomLabel }}</text>
                  <text class="monitor-card__preview-footer-text">{{ item.channelLabel }}</text>
                </view>
              </view>

              <view class="monitor-card__head">
                <view class="monitor-card__title-group">
                  <text class="monitor-card__title">{{ item.title }}</text>
                  <text class="monitor-card__meta">{{ item.statusText }}</text>
                </view>
              </view>

              <view class="monitor-card__info-grid">
                <view class="monitor-card__info-item">
                  <text class="monitor-card__info-label">设备编号</text>
                  <text class="monitor-card__info-value">{{ item.serialLabel }}</text>
                </view>
                <view class="monitor-card__info-item">
                  <text class="monitor-card__info-label">接入平台</text>
                  <text class="monitor-card__info-value">{{ item.providerLabel }}</text>
                </view>
              </view>

              <view class="monitor-card__actions">
                <button class="ghost-btn monitor-card__button monitor-card__button--secondary" @tap.stop="openVideoDevicePage" @click.stop="openVideoDevicePage">
                  设备配置
                </button>
                <button class="primary-btn monitor-card__button" @tap.stop="openPublicMonitor(item.id, item.title)" @click.stop="openPublicMonitor(item.id, item.title)">
                  {{ item.actionLabel }}
                </button>
              </view>
            </view>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.summary-strip {
  padding: 28rpx 18rpx;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12rpx;
  background: linear-gradient(180deg, rgba(255, 248, 243, 0.98) 0%, #ffffff 100%);
}

.summary-strip__item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10rpx;
  padding: 8rpx;
}

.summary-strip__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.summary-strip__value {
  font-size: 56rpx;
  font-weight: 700;
  color: var(--merchant-primary-strong);
}

.filter-panel {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
  padding: 28rpx 24rpx;
}

.filter-panel__title-row {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.category-strip {
  display: flex;
  flex-wrap: wrap;
  gap: 14rpx;
  color: #8b8b8b;
  font-size: 24rpx;
  font-weight: 700;
}

.category-strip__item {
  min-height: 56rpx;
  padding: 0 22rpx;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.78);
  border: 1rpx solid var(--merchant-border);
  color: #7e756f;
}

.category-strip__item--active {
  background: var(--merchant-primary-soft);
  border-color: rgba(255, 138, 25, 0.18);
  color: var(--merchant-primary);
}

.chip-list {
  display: flex;
  flex-wrap: wrap;
  gap: 14rpx;
}

.chip {
  padding: 14rpx 22rpx;
  border-radius: 999rpx;
  background: #fff;
  border: 1rpx solid var(--merchant-border);
  color: #8b857c;
  font-size: 24rpx;
  font-weight: 600;
}

.chip--active {
  background: var(--merchant-primary-soft);
  border-color: rgba(255, 138, 25, 0.18);
  color: var(--merchant-primary);
}

.card-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18rpx;
}

.state-panel {
  padding: 24rpx;
  font-size: 24rpx;
  color: var(--merchant-muted);
}

.state-panel--block {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
  align-items: flex-start;
}

.state-panel__actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
  width: 100%;
}

.monitor-panel {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.monitor-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20rpx;
  flex-wrap: wrap;
}

.monitor-toolbar__meta {
  display: flex;
  flex-direction: column;
  gap: 6rpx;
}

.monitor-toolbar__title {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.monitor-toolbar__time {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.monitor-toolbar__button {
  min-height: 70rpx;
  padding: 0 24rpx;
  font-size: 24rpx;
}

.monitor-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18rpx;
}

.monitor-card {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 20rpx;
  text-align: left;
}

.monitor-card__preview {
  position: relative;
  min-height: 188rpx;
  border-radius: 20rpx;
  overflow: hidden;
  background:
    linear-gradient(135deg, rgba(35, 35, 35, 0.96) 0%, rgba(74, 74, 74, 0.92) 52%, rgba(28, 28, 28, 0.98) 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.monitor-card__preview::after {
  content: '';
  position: absolute;
  inset: 0;
  background:
    linear-gradient(rgba(255, 255, 255, 0.04) 1rpx, transparent 1rpx),
    linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1rpx, transparent 1rpx);
  background-size: 28rpx 28rpx;
  opacity: 0.35;
}

.monitor-card__preview-badge {
  position: absolute;
  top: 16rpx;
  left: 16rpx;
  z-index: 1;
  min-height: 36rpx;
  padding: 0 12rpx;
  border-radius: 999rpx;
  background: rgba(239, 68, 68, 0.92);
  display: inline-flex;
  align-items: center;
}

.monitor-card__preview-badge-text {
  font-size: 18rpx;
  font-weight: 700;
  color: #fff;
}

.monitor-card__status {
  position: absolute;
  top: 16rpx;
  right: 16rpx;
  z-index: 1;
  min-height: 38rpx;
  padding: 0 14rpx;
  font-size: 20rpx;
}

.monitor-card__preview-center {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10rpx;
}

.monitor-card__preview-label {
  min-width: 92rpx;
  min-height: 92rpx;
  padding: 0 14rpx;
  border-radius: 28rpx;
  background: rgba(255, 255, 255, 0.14);
  border: 1rpx solid rgba(255, 255, 255, 0.2);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 28rpx;
  font-weight: 800;
  color: #fff;
}

.monitor-card__preview-meta {
  font-size: 20rpx;
  color: rgba(255, 255, 255, 0.82);
}

.monitor-card__preview-footer {
  position: absolute;
  left: 16rpx;
  right: 16rpx;
  bottom: 16rpx;
  z-index: 1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12rpx;
}

.monitor-card__preview-footer-text {
  max-width: 48%;
  font-size: 20rpx;
  color: rgba(255, 255, 255, 0.88);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.monitor-card__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12rpx;
}

.monitor-card__title-group {
  display: flex;
  flex-direction: column;
  gap: 6rpx;
  min-width: 0;
}

.monitor-card__title {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.4;
}

.monitor-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.monitor-card__info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
}

.monitor-card__info-item {
  padding: 16rpx 18rpx;
  border-radius: 20rpx;
  background: rgba(255, 247, 240, 0.9);
  display: flex;
  flex-direction: column;
  gap: 6rpx;
}

.monitor-card__info-label {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.monitor-card__info-value {
  font-size: 22rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.4;
  word-break: break-all;
}

.monitor-card__actions {
  display: flex;
  justify-content: flex-end;
  gap: 12rpx;
  flex-wrap: wrap;
}

.monitor-card__button {
  min-width: 148rpx;
  min-height: 72rpx;
  padding: 0 24rpx;
  font-size: 24rpx;
  box-shadow: none;
}

.monitor-card__button--secondary {
  background: rgba(255, 255, 255, 0.92);
}

.monitor-empty {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.monitor-empty__button {
  align-self: flex-start;
}
</style>
