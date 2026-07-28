<script setup lang="ts">
import { computed, ref } from 'vue';
import { onLoad, onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import DeviceActionPanel from '@/components/DeviceActionPanel.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import { useCurrentStoreContext, usePermissionAccess } from '@/hooks';
import { useDeviceStateStore } from '@/stores';
import type { DeviceActionItem } from '@/types';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateBackOrTo, navigateTo, showToast } from '@/utils/navigation';

const deviceStore = useDeviceStateStore();
const { currentStoreSummary } = useCurrentStoreContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();

const roomId = ref('');
const deviceId = ref('');
const pageError = ref('');
const hasBootstrapped = ref(false);

const roomSummary = computed(() => deviceStore.debugRoomCards.find((item) => item.roomId === roomId.value) || null);
const canAccessRoomDebug = computed(() =>
  hasActionPermission('device.debug.view')
  || hasActionPermission('device.debug.manage')
  || hasActionPermission('merchant.super'),
);
const debugCards = computed(() => {
  const cards = [...deviceStore.roomDeviceCards];
  if (!deviceId.value) {
    return cards;
  }

  return cards.sort((left, right) => Number(right.id === deviceId.value) - Number(left.id === deviceId.value));
});
const selectedDevice = computed(() => debugCards.value.find((item) => item.id === deviceId.value) || debugCards.value[0] || null);
const currentError = computed(() => pageError.value || deviceStore.error);
const hasDebugData = computed(() => debugCards.value.length > 0 || Boolean(roomSummary.value));
const hasPartialSyncError = computed(() => Boolean(currentError.value) && hasDebugData.value);
const roomSummaryRows = computed(() => [
  { label: '门店', value: currentStoreSummary.value.storeName || '未选择门店' },
  { label: '房间', value: roomSummary.value?.roomName || selectedDevice.value?.roomName || '-' },
  { label: '房型', value: roomSummary.value?.categoryName || '-' },
  { label: '房态', value: roomSummary.value?.roomStateText || '-' },
  { label: '设备数', value: roomSummary.value?.deviceCountText || `已加载 ${debugCards.value.length} 台设备` },
  { label: '订单上下文', value: roomSummary.value?.orderText || '暂无在场订单' },
  { label: '上次结束', value: roomSummary.value?.lastOrderEndAt || '-' },
  { label: '当前设备', value: selectedDevice.value?.operatorHint || '-' },
]);
const roomQuickActions = computed<DeviceActionItem[]>(() => {
  if (!roomId.value) {
    return [];
  }

  return [
    {
      key: 'reload-room-devices',
      label: '刷新状态',
      description: '重新拉取当前房间设备状态',
      tone: 'primary',
    },
    {
      key: 'room-open-door',
      label: '房间开门',
      description: '对当前房间执行开门动作',
      tone: 'success',
    },
    {
      key: 'room-turn-on',
      label: '全部打开',
      description: '按当前房间批量打开设备',
      tone: 'warning',
    },
    {
      key: 'room-turn-off',
      label: '全部关闭',
      description: '按当前房间批量关闭设备',
      tone: 'danger',
    },
    {
      key: 'projector-command',
      label: '投影遥控',
      description: '进入当前房间投影设备遥控页',
      tone: 'warning',
      actionType: 'navigate',
    },
  ];
});

function selectDevice(targetDeviceId: string): void {
  deviceId.value = targetDeviceId;
}

async function loadRoomDevices(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId || !roomId.value) {
    return;
  }

  deviceStore.setContext(storeId, roomId.value);
  await deviceStore.loadRoomDevices(roomId.value);
  if (deviceStore.error) {
    return;
  }
  if (!deviceId.value || !deviceStore.roomDeviceCards.some((item) => item.id === deviceId.value)) {
    deviceId.value = deviceStore.roomDeviceCards[0]?.id || '';
  }
}

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshRoomDevices(showSuccess = false): Promise<void> {
  pageError.value = '';
  try {
    await loadRoomDevices();
    if (currentError.value) {
      showToast(currentError.value);
      return;
    }
    if (showSuccess) {
      showToast('房间设备状态已刷新');
    }
  } catch (error) {
    pageError.value = error instanceof Error ? error.message : '房间设备调试加载失败';
    showToast(pageError.value);
  } finally {
    stopPullRefresh();
  }
}

async function handleAction(action: DeviceActionItem): Promise<void> {
  try {
    if (action.key === 'reload-room-devices') {
      await refreshRoomDevices(true);
      return;
    }

    if (action.key === 'room-open-door') {
      await deviceStore.openRoomDoor(roomId.value, deviceId.value || undefined);
      await loadRoomDevices();
      showToast('房间开门指令已发送');
      return;
    }

    if (action.key === 'room-turn-on') {
      await deviceStore.runRoomBatchAction(roomId.value, 1);
      await loadRoomDevices();
      showToast('当前房间设备已批量打开');
      return;
    }

    if (action.key === 'room-turn-off') {
      await deviceStore.runRoomBatchAction(roomId.value, 0);
      await loadRoomDevices();
      showToast('当前房间设备已批量关闭');
      return;
    }

    if (action.key === 'room-debug' && action.route) {
      deviceId.value = String(action.payload?.device_id || deviceId.value || '');
      navigateTo(action.route);
      return;
    }

    if (action.key === 'projector-command') {
      navigateTo(`${MERCHANT_APP_ROUTES.deviceProjectorRemote}?room_id=${encodeURIComponent(roomId.value)}`);
      return;
    }

    await deviceStore.runAction(action, {
      carport_id: roomId.value,
      room_id: roomId.value,
      device_id: deviceId.value || action.payload?.device_id,
    });
    await loadRoomDevices();
    showToast('调试动作已执行');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '调试动作执行失败');
  }
}

onLoad((query) => {
  roomId.value = typeof query.room_id === 'string' ? query.room_id : '';
  deviceId.value = typeof query.device_id === 'string' ? query.device_id : '';
});

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshRoomDevices();
});

onPullDownRefresh(() => {
  void refreshRoomDevices(true);
});
</script>

<template>
  <MerchantPageShell
    title="房间调试"
    subtitle="房间级设备调试、投影遥控和状态刷新统一走动作面板"
    :fallback-route="MERCHANT_APP_ROUTES.device"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.device') || !canAccessRoomDebug"
      title="无法访问房间调试"
      description="当前账号没有查看房间调试页的权限。"
    />
    <template v-else>
      <SectionCard v-if="!roomId" title="房间调试" subtitle="当前路由缺少房间上下文">
        <text class="placeholder-text">请从设备总览的房间调试入口或房态详情进入当前页面。</text>
      </SectionCard>

      <template v-else>
        <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
          <view class="soft-alert__copy">
            <text class="soft-alert__title">房间调试信息已回显，但本次同步失败</text>
            <text class="soft-alert__desc">{{ currentError }}</text>
          </view>
          <view class="soft-alert__actions">
            <button class="ghost-btn" @tap="refreshRoomDevices(true)" @click="refreshRoomDevices(true)">重新同步</button>
            <button class="ghost-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.device, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.device, 'redirect')">返回设备页</button>
          </view>
        </view>

        <SectionCard title="调试上下文" subtitle="当前房间及其设备列表">
          <view class="kv-list">
            <view v-for="item in roomSummaryRows" :key="item.label" class="kv-row">
              <text class="kv-row__label">{{ item.label }}</text>
              <text class="kv-row__value">{{ item.value }}</text>
            </view>
          </view>
        </SectionCard>

        <SectionCard title="房间动作" subtitle="先刷新状态，再对当前房间设备执行调试">
          <DeviceActionPanel :actions="roomQuickActions" :disabled="deviceStore.actionLoading" @select="handleAction" />
          <view class="context-note">
            <text class="context-note__title">调试说明</text>
            <text class="context-note__desc">开门、批量开关和设备动作执行后，会重新拉取当前房间设备状态；最终状态以后端返回为准。</text>
          </view>
        </SectionCard>

        <SectionCard title="设备调试列表">
          <view v-if="deviceStore.loading && !hasDebugData" class="placeholder-text">房间设备加载中...</view>
          <view v-else-if="currentError && !hasDebugData" class="state-block">
            <text class="placeholder-text">{{ currentError }}</text>
            <button class="ghost-btn state-block__action" @tap="refreshRoomDevices()">重新加载</button>
          </view>
          <view v-else-if="debugCards.length === 0" class="placeholder-text">当前房间暂无设备调试数据。</view>
          <view v-else class="card-list">
            <view
              v-for="item in debugCards"
              :key="item.id"
              class="debug-device-card page-panel"
              :class="{ 'debug-device-card--active': item.id === deviceId }"
              @tap="selectDevice(item.id)"
            >
              <view class="debug-device-card__head">
                <view class="debug-device-card__main">
                  <text class="debug-device-card__title">{{ item.operatorHint }}</text>
                  <text class="debug-device-card__meta">{{ item.deviceTypeText }} / {{ item.roomName }}</text>
                </view>
                <view class="debug-device-card__status">
                  <text v-if="item.id === deviceId" class="debug-device-card__focus">当前设备</text>
                  <text class="status-tag" :class="`status-tag--${item.statusTone}`">{{ item.statusText }}</text>
                </view>
              </view>
              <DeviceActionPanel
                :title="item.id === deviceId ? '当前设备动作' : '设备动作'"
                :actions="item.actions"
                :disabled="deviceStore.actionLoading"
                @select="handleAction"
              />
            </view>
          </view>
        </SectionCard>

        <SectionCard title="快捷入口" subtitle="继续回到设备总览、房态详情或投影遥控">
          <view class="shortcut-grid">
            <button class="ghost-btn shortcut-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.device, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.device, 'redirect')">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">设备总览</text>
                <text class="shortcut-btn__desc">返回设备总览继续查看其他设备状态</text>
              </view>
            </button>
            <button
              v-if="roomId"
              class="ghost-btn shortcut-btn"
              @tap="navigateTo(`/pages/board/detail?room_id=${encodeURIComponent(roomId)}`)"
              @click="navigateTo(`/pages/board/detail?room_id=${encodeURIComponent(roomId)}`)"
            >
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">房态详情</text>
                <text class="shortcut-btn__desc">回到当前房间的房态现场继续查看订单与监控</text>
              </view>
            </button>
            <button
              v-if="roomId"
              class="ghost-btn shortcut-btn"
              @tap="navigateTo(`${MERCHANT_APP_ROUTES.deviceProjectorRemote}?room_id=${encodeURIComponent(roomId)}`)"
              @click="navigateTo(`${MERCHANT_APP_ROUTES.deviceProjectorRemote}?room_id=${encodeURIComponent(roomId)}`)"
            >
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">投影遥控</text>
                <text class="shortcut-btn__desc">进入当前房间的投影控制页继续联调</text>
              </view>
            </button>
          </view>
        </SectionCard>
      </template>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.card-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.context-note {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 249, 244, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.context-note__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.context-note__desc {
  font-size: 22rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
}

.state-block__action {
  align-self: flex-start;
}

.debug-device-card {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 20rpx;
}

.debug-device-card--active {
  border-color: rgba(14, 165, 233, 0.35);
  box-shadow: 0 0 0 2rpx rgba(14, 165, 233, 0.08);
}

.debug-device-card__head,
.debug-device-card__status {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.debug-device-card__main,
.debug-device-card__status {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.debug-device-card__status {
  align-items: flex-end;
}

.debug-device-card__title {
  font-size: 26rpx;
  font-weight: 600;
  color: var(--merchant-text);
}

.debug-device-card__meta,
.debug-device-card__focus {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.debug-device-card__focus {
  color: var(--merchant-primary);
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
