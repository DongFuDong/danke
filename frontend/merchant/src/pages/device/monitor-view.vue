<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onLoad, onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import DeviceActionPanel from '@/components/DeviceActionPanel.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import { useCurrentStoreContext, usePermissionAccess } from '@/hooks';
import { useDeviceStateStore } from '@/stores';
import type { DeviceActionItem, MonitorStreamView } from '@/types';
import { showToast } from '@/utils/navigation';
import { toDateTimeText } from '@/utils/formatters';

type MonitorPlayMode = 'real' | 'playback';

const deviceStore = useDeviceStateStore();
const { currentStoreSummary } = useCurrentStoreContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();

const monitorId = ref('');
const monitorName = ref('');
const playMode = ref<MonitorPlayMode>('real');
const lastLoadedAt = ref('');
const pageError = ref('');
const playerRenderKey = ref(0);

const playbackForm = reactive({
  selectedDate: formatDate(new Date()),
  startHm: '00:00',
  endHm: '23:59',
});

const canAccessMonitor = computed(() =>
  hasActionPermission('device.video.view')
  || hasActionPermission('device.video.update')
  || hasActionPermission('merchant.super'),
);

const stream = computed<MonitorStreamView | null>(() => {
  const selected = deviceStore.selectedStream && deviceStore.selectedStream.id === monitorId.value
    ? deviceStore.selectedStream
    : null;
  const base = deviceStore.monitorStreams.find((item) => item.id === monitorId.value) || null;

  if (!selected && !base) {
    return null;
  }

  return {
    id: selected?.id || base?.id || monitorId.value,
    title: selected?.title || base?.title || monitorName.value || '监控画面',
    roomName: selected?.roomName || base?.roomName || '未绑定房间',
    streamUrl: selected?.streamUrl || base?.streamUrl || '',
    accessToken: selected?.accessToken || base?.accessToken || '',
    deviceSerial: selected?.deviceSerial || base?.deviceSerial || '',
    channelNo: selected?.channelNo || base?.channelNo || '',
    providerText: selected?.providerText || base?.providerText || 'HIKCLOUD',
    statusText: selected?.statusText || base?.statusText || '待拉流',
  };
});

const canPreviewInline = computed(() => {
  const url = stream.value?.streamUrl || '';
  return /\.(m3u8|mp4|webm|flv)(\?|$)/i.test(url);
});

const canPlayEzplayer = computed(() => {
  const current = stream.value;
  if (!current) {
    return false;
  }

  const channelNo = Number(current.channelNo || 0);
  if (!(current.accessToken && current.deviceSerial && channelNo > 0 && current.streamUrl)) {
    return false;
  }

  if (playMode.value === 'playback') {
    return Boolean(playbackStartTime.value && playbackEndTime.value);
  }

  return true;
});

const ezplayerType = computed(() => (playMode.value === 'playback' ? 'local' : 'live'));
const playbackStartTime = computed(() =>
  playMode.value === 'playback'
    ? `${playbackForm.selectedDate} ${playbackForm.startHm}:00`
    : '',
);
const playbackEndTime = computed(() =>
  playMode.value === 'playback'
    ? `${playbackForm.selectedDate} ${playbackForm.endHm}:59`
    : '',
);

const monitorActions = computed<DeviceActionItem[]>(() => [
  {
    key: 'refresh-stream',
    label: '刷新播放',
    description: playMode.value === 'real' ? '重新拉取实时播放流地址' : '重新拉取历史回放流地址',
    tone: 'primary',
  },
  {
    key: 'copy-stream-url',
    label: '复制流地址',
    description: '复制当前监控播放地址',
    tone: 'success',
    actionType: 'copy',
    disabled: !stream.value?.streamUrl,
  },
  {
    key: 'copy-token',
    label: '复制令牌',
    description: '复制当前访问令牌，便于排查播放器问题',
    tone: 'warning',
    actionType: 'copy',
    disabled: !stream.value?.accessToken,
  },
  {
    key: 'copy-device-serial',
    label: '复制序列号',
    description: '复制海康设备序列号',
    tone: 'primary',
    actionType: 'copy',
    disabled: !stream.value?.deviceSerial,
  },
]);

const infoRows = computed(() => [
  { label: '监控标题', value: stream.value?.title || monitorName.value || '-' },
  { label: '当前门店', value: currentStoreSummary.value.storeName || '未选择门店' },
  { label: '关联房间', value: stream.value?.roomName || '-' },
  { label: '播放模式', value: playMode.value === 'real' ? '实时' : '回放' },
  { label: '供应商', value: stream.value?.providerText || '-' },
  { label: '设备序列号', value: stream.value?.deviceSerial || '-' },
  { label: '通道号', value: stream.value?.channelNo || '-' },
  { label: '最近刷新时间', value: lastLoadedAt.value || '-' },
  { label: '播放地址', value: stream.value?.streamUrl || '-' },
  { label: '访问令牌', value: stream.value?.accessToken || '-' },
]);

function formatDate(date: Date): string {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function validatePlaybackRange(): boolean {
  return playbackForm.startHm < playbackForm.endHm;
}

function buildPayload(storeId: string): Record<string, unknown> {
  const payload: Record<string, unknown> = {
    id: monitorId.value,
    monitor_id: monitorId.value,
    store_id: storeId,
    protocol: playMode.value === 'playback' ? 4 : 3,
    quality: 1,
    support_h265: 0,
    play_type: playMode.value === 'playback' ? 2 : 1,
  };

  if (playMode.value === 'playback') {
    payload.start_time = playbackStartTime.value;
    payload.stop_time = playbackEndTime.value;
  }

  return payload;
}

async function ensureStreamBundle(storeId: string): Promise<void> {
  deviceStore.setContext(storeId);
  if (!deviceStore.monitorStreams.some((item) => item.id === monitorId.value)) {
    await deviceStore.loadStoreDevices().catch(() => {
      // The playback path can still work even if the list prefetch fails.
    });
  }
}

async function loadStream(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId || !monitorId.value) {
    return;
  }

  if (playMode.value === 'playback' && !validatePlaybackRange()) {
    showToast('结束时间必须晚于开始时间');
    return;
  }

  await ensureStreamBundle(storeId);
  await deviceStore.playMonitor(buildPayload(storeId));
  lastLoadedAt.value = toDateTimeText(new Date().toISOString());
  pageError.value = '';
  playerRenderKey.value = Date.now();
}

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshStream(showSuccess = false): Promise<void> {
  pageError.value = '';
  try {
    await loadStream();
    if (showSuccess) {
      showToast(playMode.value === 'real' ? '实时监控已刷新' : '回放流已刷新');
    }
  } catch (error) {
    pageError.value = error instanceof Error ? error.message : '监控流加载失败';
    showToast(pageError.value);
  } finally {
    stopPullRefresh();
  }
}

function copyText(value: string, label: string): void {
  if (!value) {
    showToast(`暂无可复制的${label}`);
    return;
  }

  const runtime = (globalThis as {
    uni?: {
      setClipboardData?: (options: {
        data: string;
        success?: () => void;
        fail?: () => void;
      }) => void;
    };
  }).uni;

  if (!runtime?.setClipboardData) {
    showToast('当前环境不支持复制');
    return;
  }

  runtime.setClipboardData({
    data: value,
    success: () => showToast(`${label}已复制`),
    fail: () => showToast(`${label}复制失败`),
  });
}

async function handleAction(action: DeviceActionItem): Promise<void> {
  if (action.key === 'refresh-stream') {
    await refreshStream(true);
    return;
  }

  if (action.key === 'copy-stream-url') {
    copyText(stream.value?.streamUrl || '', '流地址');
    return;
  }

  if (action.key === 'copy-token') {
    copyText(stream.value?.accessToken || '', '访问令牌');
    return;
  }

  if (action.key === 'copy-device-serial') {
    copyText(stream.value?.deviceSerial || '', '设备序列号');
  }
}

async function switchMode(mode: MonitorPlayMode): Promise<void> {
  if (playMode.value === mode) {
    return;
  }

  playMode.value = mode;
  try {
    await loadStream();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '监控模式切换失败');
  }
}

async function handleDateChange(value: string): Promise<void> {
  playbackForm.selectedDate = value;
  if (playMode.value === 'playback') {
    await refreshStream();
  }
}

async function handleStartChange(value: string): Promise<void> {
  playbackForm.startHm = value;
  if (!validatePlaybackRange()) {
    showToast('结束时间必须晚于开始时间');
    return;
  }

  if (playMode.value === 'playback') {
    await refreshStream();
  }
}

async function handleEndChange(value: string): Promise<void> {
  playbackForm.endHm = value;
  if (!validatePlaybackRange()) {
    showToast('结束时间必须晚于开始时间');
    return;
  }

  if (playMode.value === 'playback') {
    await refreshStream();
  }
}

function handleEzplayerError(event: unknown): void {
  const detail = (event as { detail?: Record<string, unknown> })?.detail || (event as Record<string, unknown>) || {};
  const code = String(detail.code || '');
  let message = String(detail.errMsg || detail.message || detail.msg || '视频播放失败');

  if (code === '10002') {
    message = '访问令牌无效或已过期';
  } else if (code === '20002') {
    message = '监控设备不存在或门店未授权';
  } else if (code === '10001') {
    message = '监控通道号错误';
  }

  showToast(message.slice(0, 48));
}

onLoad((query) => {
  monitorId.value = typeof query.id === 'string' ? query.id : '';
  monitorName.value = typeof query.name === 'string' ? decodeURIComponent(query.name) : '';
});

onShow(() => {
  void refreshStream();
});

onPullDownRefresh(() => {
  void refreshStream(true);
});
</script>

<template>
  <MerchantPageShell title="监控查看" subtitle="支持门店监控实时预览、历史回放和播放参数排查">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.device') || !canAccessMonitor"
      title="无法访问监控查看"
      description="当前账号没有查看监控画面的权限。"
    />
    <template v-else-if="!monitorId">
      <SectionCard title="监控查看">
        <text class="placeholder-text">当前路由缺少监控设备 ID，请从监控设备页或房态详情页进入。</text>
      </SectionCard>
    </template>
    <template v-else>
      <SectionCard title="当前监控" subtitle="沿用旧系统的云视频查看场景，先确认门店、房间与通道信息">
        <view class="monitor-summary-card page-panel">
          <view class="monitor-summary-card__head">
            <LegacyBizIcon :title="stream?.title || monitorName || '监控查看'" tone="device" :size="84" />
            <view class="monitor-summary-card__text">
              <text class="monitor-summary-card__title">{{ stream?.title || monitorName || '监控画面' }}</text>
              <text class="monitor-summary-card__meta">{{ currentStoreSummary.storeName || '未选择门店' }} / {{ stream?.roomName || '未绑定房间' }}</text>
              <text class="monitor-summary-card__meta">{{ stream?.providerText || '海康国标' }} / 通道 {{ stream?.channelNo || '-' }}</text>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="播放模式" subtitle="实时流和历史回放共用同一套监控接口">
        <view class="mode-row">
          <button
            class="ghost-btn"
            :class="{ 'ghost-btn--active': playMode === 'real' }"
            @tap="switchMode('real')"
          >
            实时
          </button>
          <button
            class="ghost-btn"
            :class="{ 'ghost-btn--active': playMode === 'playback' }"
            @tap="switchMode('playback')"
          >
            回放
          </button>
        </view>

        <view v-if="playMode === 'playback'" class="playback-form">
          <view class="form-item">
            <text class="form-item__label">回放日期</text>
            <picker mode="date" :value="playbackForm.selectedDate" @change="handleDateChange($event.detail.value)">
              <view class="text-input text-input--picker">{{ playbackForm.selectedDate }}</view>
            </picker>
          </view>

          <view class="time-grid">
            <view class="form-item">
              <text class="form-item__label">开始时间</text>
              <picker mode="time" :value="playbackForm.startHm" @change="handleStartChange($event.detail.value)">
                <view class="text-input text-input--picker">{{ playbackForm.startHm }}</view>
              </picker>
            </view>

            <view class="form-item">
              <text class="form-item__label">结束时间</text>
              <picker mode="time" :value="playbackForm.endHm" @change="handleEndChange($event.detail.value)">
                <view class="text-input text-input--picker">{{ playbackForm.endHm }}</view>
              </picker>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="监控操作" subtitle="刷新播放流，并复制排查问题所需的关键参数">
        <DeviceActionPanel :actions="monitorActions" :disabled="deviceStore.actionLoading" @select="handleAction" />
      </SectionCard>

      <SectionCard title="视频预览" subtitle="H5 优先使用 video，微信小程序支持 ezplayer 插件播放">
        <view v-if="deviceStore.actionLoading" class="placeholder-text">监控流加载中...</view>
        <view v-else-if="pageError" class="state-block">
          <text class="placeholder-text">{{ pageError }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshStream()">重新加载</button>
        </view>
        <view v-else-if="!stream" class="placeholder-text">未找到监控流信息。</view>
        <view v-else class="preview-panel">
          <!-- #ifdef MP-WEIXIN -->
          <ezplayer
            v-if="canPlayEzplayer"
            :key="playerRenderKey"
            id="merchantMonitorEzplayer"
            width="100%"
            height="420rpx"
            :accessToken="stream.accessToken"
            :url="stream.streamUrl"
            :deviceSerial="stream.deviceSerial"
            :channel-no="Number(stream.channelNo || 0)"
            :parse-url="false"
            :type="ezplayerType"
            :startTime="playMode === 'playback' ? playbackStartTime : ''"
            :endTime="playMode === 'playback' ? playbackEndTime : ''"
            @handleError="handleEzplayerError"
          />
          <view v-else class="placeholder-block">
            <text class="placeholder-text">当前监控还未返回可供小程序播放器使用的完整参数，请先检查播放地址、序列号和令牌。</text>
          </view>
          <!-- #endif -->

          <!-- #ifndef MP-WEIXIN -->
          <video
            v-if="canPreviewInline"
            class="monitor-video"
            :src="stream.streamUrl"
            controls
            autoplay
            muted
            object-fit="contain"
          />
          <view v-else class="placeholder-block">
            <text class="placeholder-text">当前播放地址不支持 H5 内嵌预览，请复制播放地址到厂商工具中排查。</text>
          </view>
          <!-- #endif -->
        </view>
      </SectionCard>

      <SectionCard title="监控信息" subtitle="优先检查播放地址、设备序列号、通道号和访问令牌">
        <view class="kv-list">
          <view v-for="item in infoRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text
              class="kv-row__value"
              :class="{ 'kv-row__value--wrap': item.label === '播放地址' || item.label === '访问令牌' }"
            >
              {{ item.value }}
            </text>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.mode-row,
.time-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.monitor-summary-card {
  padding: 22rpx 20rpx;
  background: linear-gradient(180deg, rgba(255, 250, 244, 0.98) 0%, #ffffff 100%);
}

.monitor-summary-card__head {
  display: flex;
  align-items: center;
  gap: 16rpx;
}

.monitor-summary-card__text {
  min-width: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.monitor-summary-card__title {
  font-size: 30rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.monitor-summary-card__meta {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.state-block,
.playback-form,
.preview-panel,
.placeholder-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.form-item {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.form-item__label {
  font-size: 24rpx;
  color: var(--merchant-text);
}

.text-input--picker {
  display: flex;
  align-items: center;
}

.monitor-video {
  width: 100%;
  height: 420rpx;
  border-radius: 16rpx;
  background: #0f172a;
}

.ghost-btn--active {
  border-color: rgba(255, 154, 31, 0.35);
  background: rgba(255, 154, 31, 0.14);
  color: var(--merchant-primary);
}

.kv-list {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
}

.kv-row {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding-bottom: 14rpx;
  border-bottom: 1rpx solid var(--merchant-border);
}

.kv-row:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.kv-row__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.kv-row__value {
  font-size: 24rpx;
  color: var(--merchant-text);
}

.kv-row__value--wrap {
  word-break: break-all;
}
</style>
