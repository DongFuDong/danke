<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onLoad, onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { deviceApi, type Store } from '@/api';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useDeviceStateStore } from '@/stores';
import { readH5QueryValue } from '@/utils/h5Query';
import { navigateTo, showToast } from '@/utils/navigation';

interface SelectOption {
  label: string;
  value: string;
}

const deviceStore = useDeviceStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();

const saving = ref(false);
const selectedStreamId = ref('');
const pageError = ref('');
const routeFocus = ref('');

const form = reactive({
  id: '',
  name: '',
  sn: '',
  status: '1',
  platform: 'legacy',
  pull_addr: '',
  device_serial: '',
  channel_no: '1',
  product_code: '',
  project_id: '',
  is_wonderful_show: '0',
  sort: '1',
  monitor_sn: '',
  monitor_username: '',
  monitor_password: '',
});

const statusOptions: SelectOption[] = [
  { label: '正常', value: '1' },
  { label: '禁用', value: '0' },
];

const platformOptions: SelectOption[] = [
  { label: '通用直连', value: 'legacy' },
  { label: '海康云眸', value: 'hikcloud' },
];

const yesNoOptions: SelectOption[] = [
  { label: '是', value: '1' },
  { label: '否', value: '0' },
];

const canEdit = computed(() =>
  hasActionPermission('device.video.update')
  || hasActionPermission('merchant.super'),
);

function pickValue(record: Record<string, unknown>, keys: string[], fallback = ''): string {
  for (const key of keys) {
    const value = record[key];
    if (value === null || value === undefined) {
      continue;
    }
    if (typeof value === 'boolean') {
      return value ? '1' : '0';
    }
    if (typeof value === 'number' && Number.isFinite(value)) {
      return String(value);
    }
    if (typeof value === 'string' && value.trim() !== '') {
      return value.trim();
    }
  }
  return fallback;
}

function resetForm(): void {
  form.id = '';
  form.name = '';
  form.sn = '';
  form.status = '1';
  form.platform = 'legacy';
  form.pull_addr = '';
  form.device_serial = '';
  form.channel_no = '1';
  form.product_code = '';
  form.project_id = '';
  form.is_wonderful_show = '0';
  form.sort = '1';
  form.monitor_sn = '';
  form.monitor_username = '';
  form.monitor_password = '';
}

function applyVideoDetail(detail: Record<string, unknown>): void {
  form.id = pickValue(detail, ['id', 'device_id', 'deviceId'], form.id);
  form.name = pickValue(detail, ['name', 'device_name'], form.name);
  form.sn = pickValue(detail, ['sn'], form.sn);
  form.status = pickValue(detail, ['status'], '1');
  form.pull_addr = pickValue(detail, ['pullAddr', 'pull_addr'], '');
  form.device_serial = pickValue(detail, ['deviceSerial', 'device_serial', 'deviceserial'], '');
  form.channel_no = pickValue(detail, ['channelNo', 'channel_no', 'channelno'], '1');
  form.product_code = pickValue(detail, ['productCode', 'product_code', 'productcode'], '');
  form.project_id = pickValue(detail, ['projectId', 'project_id', 'projectid'], '');
  form.is_wonderful_show = pickValue(detail, ['isWonderfulShow', 'is_wonderful_show'], '0');
  form.sort = pickValue(detail, ['sort'], '1');
  form.platform = pickValue(detail, ['platform'], 'legacy');

  const remark = pickValue(detail, ['remark'], '');
  if (remark) {
    try {
      const parsed = JSON.parse(remark) as Record<string, unknown>;
      form.platform = pickValue(parsed, ['platform'], form.platform);
    } catch {
      // Ignore legacy remark parse failures.
    }
  }
}

function applyMonitorDetail(detail: Record<string, unknown>): void {
  form.monitor_sn = pickValue(detail, ['sn'], form.monitor_sn || form.sn);
  form.monitor_username = pickValue(detail, ['username'], form.monitor_username);
  form.monitor_password = pickValue(detail, ['password'], form.monitor_password);
}

const streams = computed(() =>
  deviceStore.monitorStreams.filter((item) => {
    if (!routeFocus.value.trim()) {
      return true;
    }

    const keyword = routeFocus.value.trim().toLowerCase();
    const searchText = `${item.title} ${item.roomName} ${item.providerText} ${item.statusText}`.toLowerCase();
    return searchText.includes(keyword);
  }),
);

const selectedStream = computed(() =>
  streams.value.find((item) => item.id === selectedStreamId.value) || null,
);
const currentError = computed(() => pageError.value || deviceStore.error);

const selectedSummary = computed(() => {
  if (selectedStream.value) {
    return `${selectedStream.value.title} / ${selectedStream.value.roomName}`;
  }

  return '未选择现有监控设备，当前表单将用于新增视频设备。';
});

const filterSummaryText = computed(() =>
  routeFocus.value ? `当前已按“${routeFocus.value}”筛选监控设备` : '当前显示全部监控设备',
);

async function loadSelectedDetail(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId || !selectedStreamId.value) {
    return;
  }

  const [videoDetail, monitorDetail] = await Promise.all([
    deviceApi.getVideoDeviceDetail({ id: selectedStreamId.value, store_id: storeId }, { storeId }),
    deviceApi.getMonitorEditDetail({ id: selectedStreamId.value, store_id: storeId }, { storeId }).catch(() => ({})),
  ]);
  applyVideoDetail(videoDetail);
  applyMonitorDetail(monitorDetail);
}

async function loadBundle(preserveSelection = true): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    pageError.value = '';
    selectedStreamId.value = '';
    resetForm();
    return;
  }

  pageError.value = '';
  deviceStore.setContext(storeId);
  await deviceStore.loadStoreDevices();

  if (deviceStore.error) {
    selectedStreamId.value = '';
    resetForm();
    return;
  }

  const nextSelectedId = preserveSelection && streams.value.some((item) => item.id === selectedStreamId.value)
    ? selectedStreamId.value
    : streams.value[0]?.id || '';

  selectedStreamId.value = nextSelectedId;
  if (!nextSelectedId) {
    resetForm();
    return;
  }

  await loadSelectedDetail();
}

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshBundle(showSuccess = false, preserveSelection = true): Promise<void> {
  pageError.value = '';
  try {
    await loadBundle(preserveSelection);
    if (currentError.value) {
      showToast(currentError.value);
      return;
    }
    if (showSuccess) {
      showToast('监控设备已刷新');
    }
  } catch (error) {
    pageError.value = error instanceof Error ? error.message : '监控设备加载失败';
    selectedStreamId.value = '';
    resetForm();
    showToast(pageError.value);
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshBundle(false, false);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

async function selectStream(streamId: string): Promise<void> {
  pageError.value = '';
  selectedStreamId.value = streamId;
  resetForm();
  form.id = streamId;

  try {
    await loadSelectedDetail();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '监控设备详情加载失败');
  }
}

function startCreate(): void {
  selectedStreamId.value = '';
  resetForm();
}

function openStream(id: string): void {
  navigateTo(`/pages/device/monitor-view?id=${encodeURIComponent(id)}`);
}

async function saveVideoConfig(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    showToast('请先选择门店');
    return;
  }

  if (!canEdit.value) {
    showToast('当前账号没有编辑监控设备的权限');
    return;
  }

  if (!form.sn.trim()) {
    showToast('请输入设备编号');
    return;
  }

  if (!form.name.trim()) {
    showToast('请输入设备名称');
    return;
  }

  if (form.platform === 'hikcloud' && !form.device_serial.trim()) {
    showToast('海康云眸设备必须填写序列号');
    return;
  }

  saving.value = true;
  pageError.value = '';
  try {
    await Promise.all([
      deviceApi.saveVideoDevice(
        {
          id: form.id || undefined,
          name: form.name.trim(),
          sn: form.sn.trim(),
          pull_addr: form.pull_addr.trim(),
          status: Number(form.status || '1'),
          store_id: storeId,
          is_wonderful_show: Number(form.is_wonderful_show || '0'),
          sort: Number(form.sort || '1'),
          platform: form.platform,
          remark: JSON.stringify({ platform: form.platform }),
          deviceSerial: form.device_serial.trim(),
          channelNo: Number(form.channel_no || '1'),
          productCode: form.product_code.trim(),
          projectId: form.project_id.trim(),
        },
        { storeId },
      ),
      deviceApi.saveMonitor(
        {
          id: form.id || undefined,
          sn: form.monitor_sn.trim() || form.sn.trim(),
          username: form.monitor_username.trim(),
          password: form.monitor_password.trim(),
          store_id: storeId,
        },
        { storeId },
      ),
    ]);
    await refreshBundle(false, Boolean(selectedStreamId.value || form.id));
    if (currentError.value) {
      return;
    }
    showToast('监控设备已保存');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '监控设备保存失败');
  } finally {
    saving.value = false;
  }
}

function retryLoad(): void {
  void refreshBundle();
}

function hydrateRouteQuery(query?: Record<string, unknown>): void {
  const queryStreamId = typeof query?.stream_id === 'string' ? query.stream_id : readH5QueryValue('stream_id');
  const queryFocus = typeof query?.focus === 'string' ? query.focus : readH5QueryValue('focus');

  if (queryFocus) {
    routeFocus.value = queryFocus.trim();
  }
  if (queryStreamId) {
    selectedStreamId.value = queryStreamId.trim();
  }
}

onLoad((query) => {
  hydrateRouteQuery(query as Record<string, unknown>);
});

onShow(() => {
  void refreshBundle();
});

onPullDownRefresh(() => {
  void refreshBundle(true);
});
</script>

<template>
  <MerchantPageShell title="监控设备" subtitle="视频设备配置、监控凭据和播放入口统一跟随当前门店">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.device')"
      title="无法访问监控设备"
      description="当前账号没有查看监控设备页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <SectionCard title="监控设备列表" subtitle="选中设备后可编辑配置，也可直接跳播放页">
        <view v-if="routeFocus" class="soft-alert soft-alert--info">
          <view class="soft-alert__copy">
            <text class="soft-alert__title">监控快捷入口已生效</text>
            <text class="soft-alert__desc">{{ filterSummaryText }}</text>
          </view>
          <view class="soft-alert__actions">
            <button class="ghost-btn" @tap="routeFocus = ''; refreshBundle(false, false)" @click="routeFocus = ''; refreshBundle(false, false)">清除筛选</button>
            <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          </view>
        </view>
        <view v-if="deviceStore.loading" class="placeholder-text">监控设备加载中...</view>
        <view v-else-if="currentError" class="state-block">
          <text class="placeholder-text">{{ currentError }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <view v-else-if="streams.length === 0" class="placeholder-text">当前门店暂无监控设备，可直接填写下方表单新增。</view>
        <view v-else class="stream-list">
          <button
            v-for="item in streams"
            :key="item.id"
            class="stream-card page-panel"
            :class="{ 'stream-card--active': selectedStreamId === item.id }"
            @tap="selectStream(item.id)"
          >
            <view class="stream-card__head">
              <LegacyBizIcon :title="item.title" tone="device" />
              <view class="stream-card__head-text">
                <text class="stream-card__title">{{ item.title }}</text>
                <text class="stream-card__meta">{{ item.roomName }}</text>
              </view>
              <text class="status-tag" :class="item.streamUrl ? 'status-tag--success' : 'status-tag--warning'">
                {{ item.statusText }}
              </text>
            </view>
            <view class="stream-card__info-grid">
              <view class="stream-card__info-item">
                <text class="stream-card__info-label">接入平台</text>
                <text class="stream-card__info-value">{{ item.providerText }}</text>
              </view>
              <view class="stream-card__info-item">
                <text class="stream-card__info-label">查看入口</text>
                <text class="stream-card__info-value">{{ item.streamUrl ? '已可播放' : '待配置' }}</text>
              </view>
            </view>
          </button>
        </view>
      </SectionCard>

      <SectionCard title="配置详情" :subtitle="selectedSummary">
        <view class="action-row">
          <button class="ghost-btn" @tap="startCreate">新建设备</button>
          <button class="ghost-btn" :disabled="!selectedStreamId" @tap="openStream(selectedStreamId)">查看播放</button>
          <button class="primary-btn action-row__save" :disabled="saving || !canEdit" @tap="saveVideoConfig">保存配置</button>
        </view>

        <view class="form-list">
          <view class="form-item">
            <text class="form-item__label">设备名称</text>
            <input v-model="form.name" class="text-input" :disabled="!canEdit" placeholder="请输入设备名称" />
          </view>
          <view class="form-item">
            <text class="form-item__label">设备编号</text>
            <input v-model="form.sn" class="text-input" :disabled="!canEdit" placeholder="请输入设备编号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">接入平台</text>
            <view class="chip-row">
              <button
                v-for="item in platformOptions"
                :key="item.value"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.platform === item.value }"
                :disabled="!canEdit"
                @tap="form.platform = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">状态</text>
            <view class="chip-row">
              <button
                v-for="item in statusOptions"
                :key="item.value"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.status === item.value }"
                :disabled="!canEdit"
                @tap="form.status = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">拉流地址</text>
            <input v-model="form.pull_addr" class="text-input" :disabled="!canEdit" placeholder="选填，通用直连拉流地址" />
          </view>
          <view class="form-item">
            <text class="form-item__label">设备序列号</text>
            <input v-model="form.device_serial" class="text-input" :disabled="!canEdit" placeholder="海康云眸设备序列号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">通道号</text>
            <input v-model="form.channel_no" class="text-input" :disabled="!canEdit" type="number" placeholder="默认 1" />
          </view>
          <view class="form-item">
            <text class="form-item__label">产品编码</text>
            <input v-model="form.product_code" class="text-input" :disabled="!canEdit" placeholder="选填，海康资源编码" />
          </view>
          <view class="form-item">
            <text class="form-item__label">项目 ID</text>
            <input v-model="form.project_id" class="text-input" :disabled="!canEdit" placeholder="选填，项目 ID" />
          </view>
          <view class="form-item">
            <text class="form-item__label">排序</text>
            <input v-model="form.sort" class="text-input" :disabled="!canEdit" type="number" placeholder="值越小越靠前" />
          </view>
          <view class="form-item">
            <text class="form-item__label">精彩秀</text>
            <view class="chip-row">
              <button
                v-for="item in yesNoOptions"
                :key="`wonderful-${item.value}`"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': form.is_wonderful_show === item.value }"
                :disabled="!canEdit"
                @tap="form.is_wonderful_show = item.value"
              >
                {{ item.label }}
              </button>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="监控凭据" subtitle="兼容旧 monitorEdit 接口的最小配置项">
        <view class="form-list">
          <view class="form-item">
            <text class="form-item__label">监控编号</text>
            <input v-model="form.monitor_sn" class="text-input" :disabled="!canEdit" placeholder="为空时默认复用设备编号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">登录账号</text>
            <input v-model="form.monitor_username" class="text-input" :disabled="!canEdit" placeholder="选填，监控登录账号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">登录密码</text>
            <input v-model="form.monitor_password" class="text-input" :disabled="!canEdit" password placeholder="选填，监控登录密码" />
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.stream-list,
.state-block,
.form-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.stream-card {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
  padding: 20rpx;
  text-align: left;
  background: linear-gradient(180deg, rgba(255, 249, 243, 0.98) 0%, #ffffff 100%);
}

.stream-card--active {
  border-color: rgba(14, 165, 233, 0.35);
  box-shadow: 0 0 0 2rpx rgba(14, 165, 233, 0.08);
}

.stream-card__head {
  display: flex;
  align-items: center;
  gap: 14rpx;
}

.stream-card__head-text {
  min-width: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.stream-card__title {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.stream-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.stream-card__info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
}

.stream-card__info-item {
  display: flex;
  flex-direction: column;
  gap: 6rpx;
  padding: 14rpx 16rpx;
  border-radius: 18rpx;
  background: rgba(255, 247, 240, 0.9);
}

.stream-card__info-label {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.stream-card__info-value {
  font-size: 22rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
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

.action-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.action-row__save {
  grid-column: 1 / -1;
}

.chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}

.ghost-btn--active {
  border-color: rgba(14, 165, 233, 0.3);
  background: rgba(14, 165, 233, 0.08);
  color: var(--merchant-primary);
}
</style>
