<script setup lang="ts">
import { computed, ref } from 'vue';
import { onLoad, onPullDownRefresh } from '@dcloudio/uni-app';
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
const { hasPagePermission } = usePermissionAccess();
const roomId = ref('');
const loading = ref(false);
const pageError = ref('');

const remoteActions = computed<DeviceActionItem[]>(() => [
  { key: 'projector-power', label: '投影开关', description: '发送投影电源指令', tone: 'warning', payload: { carport_id: roomId.value, cmd: 'power' } },
  { key: 'projector-source', label: '切换信号源', description: '发送投影信号源指令', payload: { carport_id: roomId.value, cmd: 'source' } },
  { key: 'projector-mute', label: '静音', description: '发送静音指令', payload: { carport_id: roomId.value, cmd: 'mute' } },
  { key: 'projector-menu', label: '菜单', description: '打开投影菜单', payload: { carport_id: roomId.value, cmd: 'menu' } },
]);
const currentError = computed(() => pageError.value);
const hasRoomContext = computed(() => Boolean(roomId.value));

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshRemote(showSuccess = false): Promise<void> {
  loading.value = true;
  pageError.value = '';
  try {
    if (!roomId.value) {
      return;
    }
    if (showSuccess) {
      showToast('投影面板已刷新');
    }
  } catch (error) {
    pageError.value = error instanceof Error ? error.message : '投影面板加载失败';
    showToast(pageError.value);
  } finally {
    loading.value = false;
    stopPullRefresh();
  }
}

async function handleAction(action: DeviceActionItem): Promise<void> {
  try {
    deviceStore.setContext(currentStoreSummary.value.storeId, roomId.value);
    await deviceStore.runAction(
      {
        ...action,
        key: 'projector-command',
      },
      {
        carport_id: roomId.value,
        cmd: action.payload?.cmd,
      },
    );
    showToast('投影指令已发送');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '投影指令发送失败');
  }
}

function retryLoad(): void {
  void refreshRemote();
}

onLoad((query) => {
  roomId.value = typeof query.room_id === 'string' ? query.room_id : '';
});

onPullDownRefresh(() => {
  void refreshRemote(true);
});
</script>

<template>
  <MerchantPageShell
    title="投影遥控"
    subtitle="投影控制首版统一经语义动作面板发送后端指令"
    :fallback-route="MERCHANT_APP_ROUTES.device"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.device')"
      title="无法访问投影遥控"
      description="当前账号没有查看投影遥控页的权限。"
    />
    <template v-else>
      <SectionCard title="房间上下文">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">房间 ID</text>
            <text class="kv-row__value">{{ roomId || '-' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="投影指令">
        <view v-if="loading" class="placeholder-text">投影面板加载中...</view>
        <view v-else-if="currentError" class="state-block">
          <text class="placeholder-text">{{ currentError }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <view v-else-if="!hasRoomContext" class="placeholder-text">当前缺少房间上下文，请从房间调试或房态详情进入。</view>
        <template v-else>
          <DeviceActionPanel :actions="remoteActions" @select="handleAction" />
          <view class="context-note">
            <text class="context-note__title">联调说明</text>
            <text class="context-note__desc">投影指令会直接发送到当前房间的设备控制接口；如需继续核对房间设备状态，可返回房间调试页。</text>
          </view>
        </template>
      </SectionCard>

      <SectionCard title="快捷入口" subtitle="继续回到房间调试或设备总览">
        <view class="shortcut-grid">
          <button
            v-if="roomId"
            class="ghost-btn shortcut-btn"
            @tap="navigateTo(`${MERCHANT_APP_ROUTES.deviceRoomDebug}?room_id=${encodeURIComponent(roomId)}`)"
            @click="navigateTo(`${MERCHANT_APP_ROUTES.deviceRoomDebug}?room_id=${encodeURIComponent(roomId)}`)"
          >
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">房间调试</text>
              <text class="shortcut-btn__desc">返回当前房间调试页继续查看设备状态</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.device, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.device, 'redirect')">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">设备总览</text>
              <text class="shortcut-btn__desc">返回设备总览继续查看门禁、监控和公共设备</text>
            </view>
          </button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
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

.state-block__action {
  align-self: flex-start;
}
</style>
