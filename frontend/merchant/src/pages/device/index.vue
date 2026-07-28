<script setup lang="ts">
import { computed, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import DeviceActionPanel from '@/components/DeviceActionPanel.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useDeviceStateStore } from '@/stores';
import type { DeviceActionItem } from '@/types';
import { buildRoomDebugRoute, MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import type { Store } from '@/api';

const deviceStore = useDeviceStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const topActions = computed<DeviceActionItem[]>(() =>
  [
    { key: 'door-lock', label: '门锁', description: '跳转门禁页查看门锁与柜门设备' },
    { key: 'curtain', label: '窗帘', description: '跳转公共设备页并聚焦窗帘设备' },
    { key: 'light', label: '灯', description: '跳转公共设备页并聚焦灯光设备' },
    { key: 'socket', label: '插座', description: '跳转公共设备页并聚焦插座设备' },
    { key: 'sign-light', label: '招牌灯', description: '跳转公共设备页并聚焦招牌灯' },
    { key: 'corridor-light', label: '走廊灯', description: '跳转公共设备页并聚焦走廊灯' },
    { key: 'line-light', label: '线条灯', description: '跳转公共设备页并聚焦线条灯' },
    { key: 'tube-light', label: '筒灯', description: '跳转公共设备页并聚焦筒灯' },
  ],
);

const debugRoomCards = computed(() => deviceStore.debugRoomCards);
const hasOverviewData = computed(() => debugRoomCards.value.length > 0 || deviceStore.deviceCards.length > 0 || deviceStore.monitorStreams.length > 0);
const contextRows = computed(() => [
  { label: '当前门店', value: currentStoreSummary.value.storeName || '未选择门店' },
  { label: '调试房间', value: `${debugRoomCards.value.length} 间` },
  { label: '监控设备', value: `${deviceStore.monitorStreams.length} 路` },
  { label: '设备入口', value: `${overviewActions.length + topActions.value.length} 个` },
]);
const overviewActions = [
  { key: 'public', label: '公共设备', route: MERCHANT_APP_ROUTES.devicePublic, description: '公共区域设备配置与绑定' },
  { key: 'video', label: '监控设备', route: MERCHANT_APP_ROUTES.deviceVideo, description: '海康监控、实时查看与凭据维护' },
  { key: 'access', label: '门禁设备', route: MERCHANT_APP_ROUTES.deviceAccess, description: '门禁、柜门与通道设备管理' },
] as const;

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshDevices(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  deviceStore.setContext(storeId);

  try {
    await deviceStore.loadStoreDevices();
    if (showSuccess) {
      showToast('设备总览已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '设备总览加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshDevices();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

function handleTopAction(action: DeviceActionItem): void {
  const buildQuery = (route: string, params: Record<string, string>) => {
    const query = new URLSearchParams(params).toString();
    return query ? `${route}?${query}` : route;
  };

  const routeMap: Record<string, string> = {
    'door-lock': buildQuery(MERCHANT_APP_ROUTES.deviceAccess, { focus: 'door' }),
    curtain: buildQuery(MERCHANT_APP_ROUTES.devicePublic, { focus: 'curtain' }),
    light: buildQuery(MERCHANT_APP_ROUTES.devicePublic, { focus: 'light' }),
    socket: buildQuery(MERCHANT_APP_ROUTES.devicePublic, { focus: 'socket' }),
    'sign-light': buildQuery(MERCHANT_APP_ROUTES.devicePublic, { focus: 'sign-light' }),
    'corridor-light': buildQuery(MERCHANT_APP_ROUTES.devicePublic, { focus: 'corridor-light' }),
    'line-light': buildQuery(MERCHANT_APP_ROUTES.devicePublic, { focus: 'line-light' }),
    'tube-light': buildQuery(MERCHANT_APP_ROUTES.devicePublic, { focus: 'tube-light' }),
  };

  const route = routeMap[action.key];
  if (!route) {
    showToast('当前动作暂未开放');
    return;
  }

  navigateTo(route);
}

function openDebugRoom(roomId: string): void {
  navigateTo(buildRoomDebugRoute(roomId));
}

function openOverviewRoute(route: string): void {
  navigateTo(route);
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshDevices();
});

onPullDownRefresh(() => {
  void refreshDevices(true);
});
</script>

<template>
  <MerchantPageShell title="设备管理">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.device')"
      title="无法访问设备页"
      description="当前账号没有查看设备页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="deviceStore.error && (deviceStore.deviceCards.length > 0 || debugRoomCards.length > 0)" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">设备总览未完全同步</text>
          <text class="soft-alert__desc">{{ deviceStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshDevices(true)" @click="refreshDevices(true)">重新同步</button>
          <button class="ghost-btn" @tap="openOverviewRoute(MERCHANT_APP_ROUTES.deviceVideo)" @click="openOverviewRoute(MERCHANT_APP_ROUTES.deviceVideo)">监控设备</button>
        </view>
      </view>

      <SectionCard title="当前上下文" subtitle="确认当前设备总览属于当前门店与当前设备域">
        <view class="kv-list">
          <view v-for="item in contextRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ deviceStore.error && hasOverviewData ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="公区设备">
        <DeviceActionPanel :actions="topActions" title="设备快捷动作" @select="handleTopAction" />
        <view class="action-link-row">
          <view
            v-for="item in overviewActions"
            :key="item.key"
            class="action-link-card page-panel"
            @tap="openOverviewRoute(item.route)"
          >
            <LegacyBizIcon :title="item.label" tone="device" />
            <view class="action-link-card__content">
              <text class="action-link-card__title">{{ item.label }}</text>
              <text class="action-link-card__desc">{{ item.description }}</text>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="房间调试入口" subtitle="从当前门店房间列表进入设备调试">
        <view v-if="deviceStore.loading && debugRoomCards.length === 0" class="placeholder-text">房间调试入口加载中...</view>
        <view v-else-if="deviceStore.error && debugRoomCards.length === 0" class="state-block">
          <text class="placeholder-text">{{ deviceStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshDevices(true)" @click="refreshDevices(true)">重新加载</button>
        </view>
        <view v-else-if="debugRoomCards.length === 0" class="placeholder-text">当前门店暂无可调试房间，请先检查门店房间配置。</view>
        <view v-else class="debug-room-list">
          <view
            v-for="item in debugRoomCards"
            :key="item.roomId"
            class="debug-room-card page-panel"
            @tap="openDebugRoom(item.roomId)"
          >
            <view class="debug-room-card__head">
              <text class="debug-room-card__title">{{ item.roomName }}</text>
              <text class="status-tag" :class="`status-tag--${item.roomStateTone}`">{{ item.roomStateText }}</text>
            </view>
            <text class="debug-room-card__meta">{{ item.categoryName }} / {{ item.deviceCountText }}</text>
            <text class="debug-room-card__meta">{{ item.orderText }}</text>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.action-link-row {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
}

.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.action-link-card {
  display: flex;
  align-items: center;
  gap: 14rpx;
  padding: 20rpx;
  background: linear-gradient(180deg, rgba(255, 250, 245, 0.98) 0%, #ffffff 100%);
}

.action-link-card__content {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 6rpx;
}

.action-link-card__title {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.action-link-card__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.debug-room-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.debug-room-card {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
  padding: 22rpx 20rpx;
  text-align: left;
  background: linear-gradient(180deg, rgba(255, 249, 243, 0.98) 0%, #ffffff 100%);
}

.debug-room-card__head {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.debug-room-card__title {
  font-size: 26rpx;
  font-weight: 600;
}

.debug-room-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
}
</style>
