<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onLoad, onShow } from '@dcloudio/uni-app';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import { useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useBoardStateStore, useDeviceStateStore, useMerchantOrderStateStore, useMerchantSessionStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showConfirm, showToast, switchTab } from '@/utils/navigation';
import { readH5QueryValue } from '@/utils/h5Query';

const sessionStore = useMerchantSessionStore();
const boardStore = useBoardStateStore();
const deviceStore = useDeviceStateStore();
const orderStore = useMerchantOrderStateStore();
const { refreshAfterOrderAction } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();

const roomId = ref('');
const renewMinutes = ref('60');
const targetRoomId = ref('');
const hasBootstrapped = ref(false);

const roomDetail = computed(() => boardStore.selectedRoomDetail);
const hasRoomDetail = computed(() => Boolean(roomDetail.value));
const hasPartialDetailError = computed(() => Boolean(boardStore.detailError) && hasRoomDetail.value);
const roomDetailRows = computed(() => {
  const detail = roomDetail.value;

  if (!detail) {
    return [];
  }

  return [
    { label: '房间名称', value: detail.roomName || detail.carportName || '-' },
    { label: '房型', value: detail.categoryName || detail.cateName || '-' },
    { label: '当前状态', value: detail.roomStateText || detail.room_state_text || '-' },
    { label: '上次结束', value: detail.lastOrderEndAt || '-' },
  ];
});

const currentOrderNo = computed(() => {
  const detail = roomDetail.value;
  if (!detail?.currentOrder) {
    return '';
  }

  return String(detail.currentOrder.order_no || detail.currentOrder.orderNo || '');
});

const nextReservationNo = computed(() => {
  const detail = roomDetail.value;
  if (!detail?.nextReservation) {
    return '';
  }

  return String(detail.nextReservation.reservation_no || detail.nextReservation.reservationNo || '');
});

const roomActionFlags = computed(() => boardStore.selectedRoomCard?.actionFlags || {
  canOpenDoor: false,
  canLock: false,
  canUnlock: false,
  canQueueCleaning: false,
  canResume: false,
  canFinishOrder: false,
  canRenew: false,
  canChangeRoom: false,
});
const roomActionLabels = computed(() => boardStore.selectedRoomCard?.availableActions || []);
const roomActionCards = computed(() => [
  {
    key: 'lock',
    title: '锁定房间',
    desc: '遇到异常或临时封控时使用，房态会立即同步刷新。',
    enabled: roomActionFlags.value.canLock,
  },
  {
    key: 'unlock',
    title: '解除锁定',
    desc: '房间恢复可用后解除限制，便于重新对外营业。',
    enabled: roomActionFlags.value.canUnlock,
  },
  {
    key: 'maintenance',
    title: '标记维护',
    desc: '将房间临时切换到维护场景，提醒现场人员处理。',
    enabled: true,
  },
  {
    key: 'queue-cleaning',
    title: '加入待清洁',
    desc: '房间待保洁时进入清洁链路，保洁任务将同步更新。',
    enabled: roomActionFlags.value.canQueueCleaning,
  },
]);

const matchedMonitor = computed(() => {
  const detail = roomDetail.value;
  const roomName = String(detail?.roomName || detail?.room_name || detail?.carportName || detail?.carport_name || '').trim();

  if (!roomName) {
    return null;
  }

  return deviceStore.monitorStreams.find((item) => String(item.roomName || '').trim() === roomName) || null;
});

const roomOverviewCards = computed(() => {
  const detail = roomDetail.value;
  if (!detail) {
    return [];
  }

  return [
    { key: 'state', label: '当前房态', value: detail.roomStateText || detail.room_state_text || '-' },
    { key: 'last-order', label: '上次结束', value: detail.lastOrderEndAt || '-' },
    { key: 'order', label: '关联订单', value: currentOrderNo.value || '暂无' },
    { key: 'reservation', label: '待开始预约', value: nextReservationNo.value || '暂无' },
  ];
});

const roomHeaderTags = computed(() => {
  const detail = roomDetail.value;
  if (!detail) {
    return [];
  }

  return [
    detail.categoryName || detail.cateName || '未分类',
    matchedMonitor.value ? '已接监控' : '未接监控',
    currentOrderNo.value ? '有在场订单' : '空场',
  ];
});

const currentOrderDetail = computed(() => {
  if (!currentOrderNo.value) {
    return null;
  }

  return orderStore.selectedOrderNo === currentOrderNo.value ? orderStore.selectedOrderDetail : null;
});

const orderSnapshotRows = computed(() => {
  if (!currentOrderDetail.value) {
    return [];
  }

  return [
    { key: 'status', label: '订单状态', value: currentOrderDetail.value.statusText },
    { key: 'payment', label: '支付状态', value: currentOrderDetail.value.paymentStatusText },
    { key: 'refund', label: '退款状态', value: currentOrderDetail.value.refundStatusText },
    { key: 'type', label: '订单类型', value: currentOrderDetail.value.orderTypeText },
  ];
});

const orderAmountPreview = computed(() => currentOrderDetail.value?.amountCards.slice(0, 2) || []);
const activeOrderHint = computed(() => {
  if (currentOrderNo.value) {
    return currentOrderDetail.value
      ? `当前订单 ${currentOrderDetail.value.statusText}，支付状态 ${currentOrderDetail.value.paymentStatusText}`
      : `当前房间已有在场订单 ${currentOrderNo.value}，详情仍在同步中`;
  }

  if (nextReservationNo.value) {
    return `下一笔预约 ${nextReservationNo.value} 已排入队列`;
  }

  return '当前房间暂无进行中的订单，可继续查看房态和设备状态';
});

const monitorSnapshotRows = computed(() => {
  if (!matchedMonitor.value) {
    return [];
  }

  return [
    { key: 'name', label: '监控名称', value: matchedMonitor.value.title || matchedMonitor.value.roomName || '-' },
    { key: 'provider', label: '接入平台', value: matchedMonitor.value.providerText || '-' },
    { key: 'room', label: '关联房间', value: matchedMonitor.value.roomName || '-' },
  ];
});
const orderActionCards = computed(() => [
  {
    key: 'renew',
    title: '续时',
    desc: '输入分钟数后提交续时，适用于现场加时。',
    enabled: roomActionFlags.value.canRenew,
  },
  {
    key: 'change-room',
    title: '换房',
    desc: '现场换房后会联动刷新订单详情与房态看板。',
    enabled: roomActionFlags.value.canChangeRoom,
  },
  {
    key: 'finish',
    title: '结束订单',
    desc: '订单完成后结束使用，相关房态和订单时间线同步更新。',
    enabled: roomActionFlags.value.canFinishOrder,
  },
  {
    key: 'monitor',
    title: '查看监控',
    desc: '如果房间已接入监控，可直接跳转查看实时画面。',
    enabled: Boolean(matchedMonitor.value),
  },
]);
const detailShortcuts = computed(() => [
  {
    key: 'board',
    label: '返回看板',
    desc: '回到房态看板继续处理现场',
    disabled: false,
    handler: openBoardPage,
  },
  {
    key: 'rooms',
    label: '房间列表',
    desc: '查看当前门店全部房间配置',
    disabled: false,
    handler: openRoomList,
  },
  {
    key: 'order',
    label: '订单详情',
    desc: currentOrderNo.value ? '查看当前房间关联订单' : '当前房间暂无进行中的订单',
    disabled: !currentOrderNo.value,
    handler: openOrderDetail,
  },
  {
    key: 'monitor',
    label: '监控画面',
    desc: matchedMonitor.value ? '进入当前房间实时监控画面' : '当前房间暂未接入监控',
    disabled: !matchedMonitor.value,
    handler: openMonitorView,
  },
]);
const contextRows = computed(() => [
  {
    label: '当前门店',
    value: String(sessionStore.currentStore?.storeName || sessionStore.currentStore?.store_name || '').trim() || '未选择门店',
  },
  {
    label: '当前房间',
    value: roomDetail.value?.roomName || roomDetail.value?.carportName || roomId.value || '未识别',
  },
  {
    label: '在场订单',
    value: currentOrderNo.value || '暂无',
  },
  {
    label: '监控状态',
    value: matchedMonitor.value ? '已接入' : '未接入',
  },
  {
    label: '下一预约',
    value: nextReservationNo.value || '暂无',
  },
  {
    label: '同步状态',
    value: hasPartialDetailError.value ? '已回显，但同步异常' : roomDetail.value ? '已正常同步' : '等待详情返回',
  },
]);

async function loadRoomDetail(): Promise<void> {
  if (!roomId.value) {
    return;
  }

  await boardStore.loadRoomDetail(roomId.value);
}

async function refreshAll(): Promise<void> {
  if (!boardStore.storeId && sessionStore.currentStore) {
    boardStore.setStoreId(String(sessionStore.currentStore.storeId || sessionStore.currentStore.store_id || sessionStore.currentStore.id || ''));
  }

  if (boardStore.storeId) {
    deviceStore.setContext(boardStore.storeId);
    await boardStore.loadRooms(boardStore.storeId);
    await deviceStore.loadStoreDevices().catch(() => {
      // 监控列表在当前页是增强信息，不阻塞房间详情。
    });
  }

  await loadRoomDetail();

  if (currentOrderNo.value) {
    orderStore.setStoreId(boardStore.storeId);
    await orderStore.loadOrderDetail(currentOrderNo.value);
  }
}

function ensureRoomId(): void {
  if (!roomId.value) {
    roomId.value = readH5QueryValue('room_id');
  }
}

async function runRoomAction(action: 'lock' | 'unlock' | 'maintenance' | 'resume' | 'queue-cleaning'): Promise<void> {
  if (!roomId.value) {
    return;
  }

  await boardStore.transitionRoom(roomId.value, action);
  await refreshAll();
  showToast('房态已刷新');
}

async function handleRenew(): Promise<void> {
  if (!currentOrderNo.value) {
    showToast('当前房间没有进行中的订单');
    return;
  }

  const duration = Number(renewMinutes.value);
  if (!Number.isFinite(duration) || duration <= 0) {
    showToast('请输入有效续时时长');
    return;
  }

  orderStore.setStoreId(boardStore.storeId);
  await orderStore.renewOrder(currentOrderNo.value, duration, roomId.value);
  await refreshAfterOrderAction(currentOrderNo.value, roomId.value);
  showToast('续时成功');
}

async function handleChangeRoom(): Promise<void> {
  if (!currentOrderNo.value) {
    showToast('当前房间没有进行中的订单');
    return;
  }

  if (!targetRoomId.value.trim()) {
    showToast('请输入目标房间编号');
    return;
  }

  orderStore.setStoreId(boardStore.storeId);
  await orderStore.changeRoom(currentOrderNo.value, targetRoomId.value.trim());
  await refreshAfterOrderAction(currentOrderNo.value, roomId.value);
  showToast('换房成功');
}

async function handleFinishOrder(): Promise<void> {
  if (!currentOrderNo.value) {
    showToast('当前房间没有进行中的订单');
    return;
  }

  const confirmed = await showConfirm('结束订单', '确定要结束当前房间关联订单吗？');
  if (!confirmed) {
    return;
  }

  orderStore.setStoreId(boardStore.storeId);
  await orderStore.finishOrder(currentOrderNo.value);
  await refreshAfterOrderAction(currentOrderNo.value, roomId.value);
  showToast('订单已结束');
}

function openOrderDetail(): void {
  if (!currentOrderNo.value) {
    return;
  }

  navigateTo(`/pages/order/detail?order_no=${encodeURIComponent(currentOrderNo.value)}`);
}

function openMonitorView(): void {
  const monitor = matchedMonitor.value;
  if (!monitor) {
    showToast('当前房间暂未匹配监控设备');
    return;
  }

  const encodedName = encodeURIComponent(monitor.title || monitor.roomName || '监控画面');
  navigateTo(`/pages/device/monitor-view?id=${encodeURIComponent(monitor.id)}&name=${encodedName}`);
}

function openRoomList(): void {
  navigateTo(MERCHANT_APP_ROUTES.storeRooms);
}

function openBoardPage(): void {
  switchTab(MERCHANT_APP_ROUTES.board);
}

function retryLoad(): void {
  void refreshAll().catch((error) => {
    showToast(error instanceof Error ? error.message : '房间详情加载失败');
  });
}

onLoad((query) => {
  roomId.value = typeof query.room_id === 'string' ? query.room_id : '';
});

onMounted(() => {
  ensureRoomId();
});

onShow(() => {
  ensureRoomId();

  if (!roomId.value) {
    return;
  }

  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshAll().catch((error) => {
    showToast(error instanceof Error ? error.message : '房间详情加载失败');
  });
});
</script>

<template>
  <MerchantPageShell
    title="房间详情"
    subtitle="查看房态、关联订单和可执行动作"
    :fallback-route="MERCHANT_APP_ROUTES.board"
    fallback-mode="switchTab"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.board')"
      title="无法访问房间详情"
      description="当前账号没有查看房态详情的权限。"
    />
    <template v-else>
      <view class="overview-panel page-panel">
        <view v-if="boardStore.detailLoading" class="detail-state">房间详情加载中...</view>
        <view v-else-if="boardStore.detailError && !hasRoomDetail" class="state-block">
          <text class="detail-state detail-state--left">{{ boardStore.detailError }}</text>
          <view class="state-block__actions">
            <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新加载</button>
            <button class="ghost-btn" @tap="openBoardPage" @click="openBoardPage">返回看板</button>
          </view>
        </view>
        <view v-else-if="!roomDetail" class="state-block">
          <text class="detail-state detail-state--left">未找到房间详情。</text>
          <view class="state-block__actions">
            <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新加载</button>
            <button class="ghost-btn" @tap="openBoardPage" @click="openBoardPage">返回看板</button>
          </view>
        </view>
        <template v-else>
          <view class="overview-panel__head">
            <view class="overview-panel__brand">
              <LegacyBizIcon title="房间" tone="store" :size="88" />
              <view class="overview-panel__copy">
                <view class="overview-panel__title-row">
                  <text class="overview-panel__title">{{ roomDetail.roomName || roomDetail.carportName || '-' }}</text>
                  <text class="status-tag" :class="`status-tag--${boardStore.selectedRoomCard?.roomStateTone || 'primary'}`">
                    {{ roomDetail.roomStateText || roomDetail.room_state_text || '未知状态' }}
                  </text>
                </view>
                <text class="overview-panel__subtitle">查看房态、现场订单、监控匹配和现场动作入口</text>
              </view>
            </view>
            <view class="overview-panel__extra">
              <text class="overview-panel__extra-label">快捷动作</text>
              <text class="overview-panel__extra-value">{{ roomActionLabels.length }} 项</text>
            </view>
          </view>

          <view class="overview-tag-list">
            <text v-for="item in roomHeaderTags" :key="item" class="overview-tag">{{ item }}</text>
          </view>

          <view class="overview-grid">
            <view v-for="item in roomOverviewCards" :key="item.key" class="overview-stat">
              <text class="overview-stat__label">{{ item.label }}</text>
              <text class="overview-stat__value">{{ item.value }}</text>
            </view>
          </view>

          <view class="detail-grid">
            <view v-for="item in roomDetailRows" :key="item.label" class="detail-card">
              <text class="detail-card__label">{{ item.label }}</text>
              <text class="detail-card__value">{{ item.value }}</text>
            </view>
          </view>

          <view class="shortcut-grid">
            <button
              v-for="item in detailShortcuts"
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
        </template>
      </view>

      <view v-if="hasPartialDetailError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">房间详情已展示，但本次同步失败</text>
          <text class="soft-alert__desc">{{ boardStore.detailError }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="openBoardPage" @click="openBoardPage">返回看板</button>
        </view>
      </view>

      <view v-if="roomDetail && !matchedMonitor" class="soft-alert soft-alert--info">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">当前房间暂未接入监控画面</text>
          <text class="soft-alert__desc">可以先继续处理房态和订单，如需补齐监控入口，可前往设备页检查房间与监控流的绑定。</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="openRoomList" @click="openRoomList">查看房间列表</button>
          <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.deviceVideo)" @click="navigateTo(MERCHANT_APP_ROUTES.deviceVideo)">前往监控设备</button>
        </view>
      </view>

      <SectionCard title="当前上下文" subtitle="确认当前房间详情属于哪家门店、哪间房和哪次现场同步">
        <view class="kv-list">
          <view v-for="item in contextRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <view v-if="roomDetail" class="snapshot-grid">
        <SectionCard title="订单快照" subtitle="当前在场订单的状态、支付和金额摘要">
          <template #extra>
            <button v-if="currentOrderNo" class="text-btn snapshot-card__action" @tap="openOrderDetail" @click="openOrderDetail">查看详情</button>
            <text v-else class="section-badge section-badge--muted">暂无订单</text>
          </template>
          <view class="snapshot-hint">{{ activeOrderHint }}</view>
          <view v-if="!currentOrderNo" class="detail-state detail-state--left">当前房间暂无进行中的订单。</view>
          <template v-else>
            <view class="snapshot-list">
              <view v-for="item in orderSnapshotRows" :key="item.key" class="snapshot-row">
                <text class="snapshot-row__label">{{ item.label }}</text>
                <text class="snapshot-row__value">{{ item.value }}</text>
              </view>
            </view>
            <view v-if="orderAmountPreview.length > 0" class="amount-preview">
              <view v-for="item in orderAmountPreview" :key="item.key" class="amount-preview__item">
                <text class="amount-preview__label">{{ item.label }}</text>
                <text class="amount-preview__value">{{ item.value }}</text>
              </view>
            </view>
          </template>
        </SectionCard>

        <SectionCard title="监控快照" subtitle="房间关联监控设备的接入情况与快捷入口">
          <template #extra>
            <button v-if="matchedMonitor" class="text-btn snapshot-card__action" @tap="openMonitorView" @click="openMonitorView">进入画面</button>
            <text v-else class="section-badge section-badge--muted">未接监控</text>
          </template>
          <view v-if="!matchedMonitor" class="detail-state detail-state--left">当前房间暂未匹配监控设备。</view>
          <template v-else>
            <view class="snapshot-list">
              <view v-for="item in monitorSnapshotRows" :key="item.key" class="snapshot-row">
                <text class="snapshot-row__label">{{ item.label }}</text>
                <text class="snapshot-row__value">{{ item.value }}</text>
              </view>
            </view>
          </template>
        </SectionCard>
      </view>

      <SectionCard v-if="roomDetail" title="房态动作" :subtitle="roomActionLabels.length > 0 ? roomActionLabels.join(' / ') : '当前房态暂无快捷动作'">
        <template #extra>
          <text class="section-badge">{{ roomActionLabels.length }} 项动作</text>
        </template>
        <view class="action-guide-grid">
          <view v-for="item in roomActionCards" :key="item.key" class="action-guide-card" :class="{ 'action-guide-card--active': item.enabled }">
            <text class="action-guide-card__title">{{ item.title }}</text>
            <text class="action-guide-card__desc">{{ item.desc }}</text>
            <text class="action-guide-card__status">{{ item.enabled ? '当前可执行' : '当前不可执行' }}</text>
          </view>
        </view>
        <view class="action-grid">
          <button class="ghost-btn" :disabled="!roomActionFlags.canLock" @tap="runRoomAction('lock')" @click="runRoomAction('lock')">锁定房间</button>
          <button class="ghost-btn" :disabled="!roomActionFlags.canUnlock" @tap="runRoomAction('unlock')" @click="runRoomAction('unlock')">解除锁定</button>
          <button class="ghost-btn" @tap="runRoomAction('maintenance')" @click="runRoomAction('maintenance')">标记维护</button>
          <button class="ghost-btn" :disabled="!roomActionFlags.canResume" @tap="runRoomAction('resume')" @click="runRoomAction('resume')">恢复营业</button>
          <button class="ghost-btn" :disabled="!roomActionFlags.canQueueCleaning" @tap="runRoomAction('queue-cleaning')" @click="runRoomAction('queue-cleaning')">加入待清洁</button>
        </view>
        <view class="context-note">
          <text class="context-note__title">执行说明</text>
          <text class="context-note__desc">房态动作会重新拉取房间详情、房态列表和在场订单快照，页面上的最终状态以后端返回为准。</text>
        </view>
      </SectionCard>

      <SectionCard v-if="roomDetail" title="订单动作" :subtitle="currentOrderNo ? '围绕当前在场订单执行续时、换房、结束等动作' : '当前房间没有进行中的订单'">
        <template #extra>
          <text class="section-badge" :class="{ 'section-badge--muted': !currentOrderNo }">
            {{ currentOrderNo ? '订单处理中' : '暂无在场订单' }}
          </text>
        </template>
        <view class="action-guide-grid">
          <view v-for="item in orderActionCards" :key="item.key" class="action-guide-card" :class="{ 'action-guide-card--active': item.enabled }">
            <text class="action-guide-card__title">{{ item.title }}</text>
            <text class="action-guide-card__desc">{{ item.desc }}</text>
            <text class="action-guide-card__status">{{ item.enabled ? '当前可执行' : '当前不可执行' }}</text>
          </view>
        </view>
        <view class="form-row">
          <input v-model="renewMinutes" class="text-input" type="number" placeholder="续时时长（分钟）" />
          <button class="primary-btn" :disabled="orderStore.actionLoading || !roomActionFlags.canRenew" @tap="handleRenew" @click="handleRenew">续时</button>
        </view>
        <view class="form-row">
          <input v-model="targetRoomId" class="text-input" placeholder="目标房间编号" />
          <button class="primary-btn" :disabled="orderStore.actionLoading || !roomActionFlags.canChangeRoom" @tap="handleChangeRoom" @click="handleChangeRoom">换房</button>
        </view>
        <view class="action-grid">
          <button class="ghost-btn" @tap="openOrderDetail" @click="openOrderDetail">查看订单详情</button>
          <button class="ghost-btn" :disabled="!matchedMonitor" @tap="openMonitorView" @click="openMonitorView">查看监控</button>
          <button class="ghost-btn" @tap="openRoomList" @click="openRoomList">房间列表</button>
          <button class="ghost-btn" :disabled="orderStore.actionLoading || !roomActionFlags.canFinishOrder" @tap="handleFinishOrder" @click="handleFinishOrder">结束订单</button>
          <button class="ghost-btn" @tap="openBoardPage" @click="openBoardPage()">返回看板</button>
        </view>
        <view class="context-note">
          <text class="context-note__title">订单联动说明</text>
          <text class="context-note__desc">续时、换房、结束订单成功后，会同步刷新订单详情和房态快照，避免现场状态与订单状态脱节。</text>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.overview-panel,
.action-panel,
.snapshot-card {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
  padding: 28rpx 24rpx;
}

.detail-state {
  font-size: 24rpx;
  color: var(--merchant-muted);
  text-align: center;
}

.detail-state--left {
  text-align: left;
}

.state-block {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.state-block__actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.overview-panel__head,
.overview-panel__brand,
.overview-panel__copy,
.overview-panel__extra,
.section-head,
.snapshot-card__head {
  display: flex;
}

.overview-panel__head,
.snapshot-card__head {
  justify-content: space-between;
  gap: 16rpx;
}

.overview-panel__brand {
  flex: 1;
  min-width: 0;
  align-items: center;
  gap: 18rpx;
}

.overview-panel__copy,
.overview-panel__extra,
.section-head {
  flex-direction: column;
  gap: 8rpx;
}

.overview-panel__copy {
  min-width: 0;
}

.overview-panel__title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12rpx;
}

.overview-panel__title {
  font-size: 32rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.overview-panel__subtitle,
.overview-panel__extra-label {
  font-size: 22rpx;
  color: var(--merchant-muted);
  line-height: 1.6;
}

.overview-panel__extra {
  min-width: 140rpx;
  align-items: flex-end;
  text-align: right;
}

.overview-panel__extra-value {
  font-size: 28rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.overview-tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}

.overview-tag {
  padding: 8rpx 16rpx;
  border-radius: 999rpx;
  background: rgba(255, 245, 236, 0.98);
  color: var(--merchant-primary);
  font-size: 22rpx;
  font-weight: 600;
}

.overview-grid,
.detail-grid,
.snapshot-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.overview-stat,
.detail-card,
.amount-preview__item {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  min-height: 138rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 251, 247, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.overview-stat__label,
.detail-card__label,
.snapshot-row__label,
.amount-preview__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.overview-stat__value,
.detail-card__value,
.snapshot-row__value,
.amount-preview__value {
  font-size: 28rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.5;
}

.section-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 48rpx;
  padding: 0 16rpx;
  border-radius: 999rpx;
  background: rgba(255, 245, 236, 0.98);
  color: var(--merchant-primary);
  font-size: 22rpx;
  font-weight: 700;
}

.section-badge--muted {
  background: rgba(255, 251, 247, 0.96);
  color: var(--merchant-muted);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.snapshot-grid {
  align-items: stretch;
}

.snapshot-card__head {
  align-items: center;
}

.snapshot-list {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
}

.snapshot-hint,
.context-note {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 249, 244, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.snapshot-hint,
.context-note__desc,
.context-note__title {
  line-height: 1.6;
}

.snapshot-hint,
.context-note__desc {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.context-note__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.snapshot-row {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.snapshot-row__value {
  text-align: right;
}

.amount-preview {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
}

.form-row {
  display: flex;
  gap: 16rpx;
}

.text-input {
  flex: 1;
}

.action-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.action-guide-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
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

.action-guide-card {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  min-height: 160rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 251, 247, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.1);
}

.action-guide-card--active {
  background: rgba(255, 246, 233, 0.96);
  border-color: rgba(255, 138, 25, 0.22);
}

.action-guide-card__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.action-guide-card__desc,
.action-guide-card__status {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.action-guide-card__status {
  color: var(--merchant-primary);
  font-weight: 600;
}
</style>
