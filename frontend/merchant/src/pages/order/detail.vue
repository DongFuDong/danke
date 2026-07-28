<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onLoad, onShow } from '@dcloudio/uni-app';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import { useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useBoardStateStore, useMerchantOrderStateStore, useMerchantSessionStore } from '@/stores';
import { buildBoardDetailRoute, MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showConfirm, showToast, switchTab } from '@/utils/navigation';
import { readH5QueryValue } from '@/utils/h5Query';

const sessionStore = useMerchantSessionStore();
const orderStore = useMerchantOrderStateStore();
const boardStore = useBoardStateStore();
const { refreshAfterOrderAction } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();

const orderNo = ref('');
const renewMinutes = ref('60');
const targetRoomId = ref('');
const hasBootstrapped = ref(false);

const detail = computed(() => orderStore.selectedOrderDetail);
const rawDetail = computed(() => orderStore.selectedOrderRaw);
const hasDetail = computed(() => Boolean(detail.value));
const hasPartialDetailError = computed(() => Boolean(orderStore.detailError) && hasDetail.value);
const availableActions = computed(() => detail.value?.actions || []);
const enabledActionLabels = computed(() => availableActions.value.filter((item) => item.enabled).map((item) => item.label));
const actionCards = computed(() => [
  {
    key: 'renew',
    title: '续时处理',
    desc: '输入分钟数后直接提交续时，成功后会联动刷新订单与房态。',
    enabled: actionEnabled('renew'),
  },
  {
    key: 'change-room',
    title: '换房处理',
    desc: '填写目标房间编号后执行换房，适合现场调整房间安排。',
    enabled: actionEnabled('change-room'),
  },
  {
    key: 'finish',
    title: '结束订单',
    desc: '订单结束后会刷新状态、时间线和相关房态数据。',
    enabled: actionEnabled('finish'),
  },
  {
    key: 'cancel-reservation',
    title: '取消预约',
    desc: '适用于带预约资源的订单，取消后会回收预约占用。',
    enabled: actionEnabled('cancel-reservation'),
  },
]);
const overviewRows = computed(() => {
  if (!detail.value) {
    return [];
  }

  return [
    { key: 'order-type', label: '订单类型', value: detail.value.orderTypeText || '-' },
    { key: 'payment-method', label: '支付方式', value: detail.value.paymentMethodText || '-' },
    { key: 'payment-status', label: '支付状态', value: detail.value.paymentStatusText || '-' },
    { key: 'refund-status', label: '退款状态', value: detail.value.refundStatusText || '-' },
  ];
});
const actionHintText = computed(() => {
  if (orderStore.actionLoading) {
    return '订单动作提交中，请稍候...';
  }

  if (enabledActionLabels.value.length === 0) {
    return '当前订单暂无可执行动作';
  }

  return `当前可执行：${enabledActionLabels.value.join(' / ')}`;
});

const cancelResourceNo = computed(() => {
  const raw = rawDetail.value as Record<string, unknown> | null;
  const basicInfo = rawDetail.value?.basic_info as Record<string, unknown> | undefined;

  return String(
    basicInfo?.prebook_id
    || raw?.prebook_id
    || basicInfo?.reservation_no
    || raw?.reservation_no
    || '',
  );
});
const relatedRoomId = computed(() => {
  const raw = rawDetail.value as Record<string, unknown> | null;
  const basicInfo = rawDetail.value?.basic_info as Record<string, unknown> | undefined;
  const value = basicInfo?.room_id || basicInfo?.carport_id || raw?.room_id || raw?.carport_id || '';
  return String(value || '').trim();
});
const resourceRows = computed(() => {
  const basicInfo = rawDetail.value?.basic_info as Record<string, unknown> | undefined;

  return [
    { key: 'store', label: '所属门店', value: String(basicInfo?.store_name || '').trim() || '-' },
    { key: 'room', label: '关联房间', value: String(basicInfo?.room_name || '').trim() || '-' },
    { key: 'reservation', label: '预约单号', value: String(basicInfo?.reservation_no || '').trim() || '-' },
    { key: 'prebook', label: '预订资源', value: String(basicInfo?.prebook_id || '').trim() || '-' },
  ];
});
const shortcutActions = computed(() => [
  {
    key: 'orders',
    label: '订单列表',
    desc: '返回订单页继续筛选和处理',
    disabled: false,
    handler: openOrderList,
  },
  {
    key: 'room',
    label: '关联房态',
    desc: relatedRoomId.value ? '跳转查看当前订单关联房间' : '当前订单暂无可跳转房间',
    disabled: !relatedRoomId.value,
    handler: openRelatedRoomDetail,
  },
  {
    key: 'board',
    label: '房态看板',
    desc: '回到门店现场看板继续操作',
    disabled: false,
    handler: openBoardPage,
  },
  {
    key: 'refresh',
    label: '重新同步',
    desc: '刷新订单详情和支付状态',
    disabled: false,
    handler: retryLoad,
  },
]);
const relationHint = computed(() => {
  if (relatedRoomId.value) {
    return `当前订单已关联房间 ${relatedRoomId.value}，可直接回到房态现场继续处理`;
  }

  if (cancelResourceNo.value) {
    return `当前订单带有预约资源 ${cancelResourceNo.value}，但未带出房间跳转编号`;
  }

  return '当前订单仅展示业务明细，若需回到现场请从房态看板或订单列表继续定位';
});
const contextRows = computed(() => [
  {
    label: '当前门店',
    value: resourceRows.value.find((item) => item.key === 'store')?.value || String(sessionStore.currentStore?.storeName || sessionStore.currentStore?.store_name || '').trim() || '未选择门店',
  },
  {
    label: '订单单号',
    value: detail.value?.orderNo || orderNo.value || '未识别',
  },
  {
    label: '关联房间',
    value: resourceRows.value.find((item) => item.key === 'room')?.value || '-',
  },
  {
    label: '支付状态',
    value: detail.value?.paymentStatusText || '-',
  },
  {
    label: '同步状态',
    value: hasPartialDetailError.value ? '已回显，但同步异常' : detail.value ? '已正常同步' : '等待详情返回',
  },
]);

async function loadDetail(): Promise<void> {
  if (!orderNo.value) {
    return;
  }

  if (!orderStore.storeId && sessionStore.currentStore) {
    orderStore.setStoreId(String(sessionStore.currentStore.storeId || sessionStore.currentStore.store_id || sessionStore.currentStore.id || ''));
  }

  await orderStore.loadOrderDetail(orderNo.value);
}

function ensureOrderNo(): void {
  if (!orderNo.value) {
    orderNo.value = readH5QueryValue('order_no');
  }
}

async function handleRenew(): Promise<void> {
  const duration = Number(renewMinutes.value);
  if (!Number.isFinite(duration) || duration <= 0) {
    showToast('请输入有效续时时长');
    return;
  }

  await orderStore.renewOrder(orderNo.value, duration);
  await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
  showToast('续时成功');
}

async function handleChangeRoom(): Promise<void> {
  if (!targetRoomId.value.trim()) {
    showToast('请输入目标房间编号');
    return;
  }

  await orderStore.changeRoom(orderNo.value, targetRoomId.value.trim());
  await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
  showToast('换房成功');
}

async function handleFinish(): Promise<void> {
  const confirmed = await showConfirm('结束订单', '确定要结束当前订单吗？');
  if (!confirmed) {
    return;
  }

  await orderStore.finishOrder(orderNo.value);
  await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
  showToast('订单已结束');
}

async function handleCancelReservation(): Promise<void> {
  if (!cancelResourceNo.value) {
    showToast('当前订单没有可取消的预约资源');
    return;
  }

  const confirmed = await showConfirm('取消预约', '确定要取消当前预约/预订吗？');
  if (!confirmed) {
    return;
  }

  await orderStore.cancelReservation(cancelResourceNo.value);
  await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
  showToast('预约已取消');
}

function actionEnabled(key: string): boolean {
  return availableActions.value.some((item) => item.key === key && item.enabled);
}

function retryLoad(): void {
  void loadDetail().catch((error) => {
    showToast(error instanceof Error ? error.message : '订单详情加载失败');
  });
}

function openOrderList(): void {
  switchTab(MERCHANT_APP_ROUTES.order);
}

function openBoardPage(): void {
  switchTab(MERCHANT_APP_ROUTES.board);
}

function openRelatedRoomDetail(): void {
  if (!relatedRoomId.value) {
    showToast('当前订单没有可跳转的房间信息');
    return;
  }

  navigateTo(buildBoardDetailRoute(relatedRoomId.value));
}

onLoad((query) => {
  orderNo.value = typeof query.order_no === 'string' ? query.order_no : '';
});

onMounted(() => {
  ensureOrderNo();
});

onShow(() => {
  ensureOrderNo();

  if (!orderNo.value) {
    return;
  }

  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void loadDetail().catch((error) => {
    showToast(error instanceof Error ? error.message : '订单详情加载失败');
  });
});
</script>

<template>
  <MerchantPageShell
    title="订单详情"
    subtitle="查看支付状态、退款记录和订单处理动作"
    :fallback-route="MERCHANT_APP_ROUTES.order"
    fallback-mode="switchTab"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.order')"
      title="无法访问订单详情"
      description="当前账号没有查看订单详情的权限。"
    />
    <template v-else>
      <view class="overview-panel page-panel">
        <view v-if="orderStore.detailLoading" class="detail-state">订单详情加载中...</view>
        <view v-else-if="orderStore.detailError && !hasDetail" class="state-block">
          <text class="detail-state detail-state--left">{{ orderStore.detailError }}</text>
          <view class="state-block__actions">
            <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新加载</button>
            <button class="ghost-btn" @tap="openOrderList" @click="openOrderList">返回列表</button>
          </view>
        </view>
        <view v-else-if="!detail" class="state-block">
          <text class="detail-state detail-state--left">未找到订单详情。</text>
          <view class="state-block__actions">
            <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新加载</button>
            <button class="ghost-btn" @tap="openOrderList" @click="openOrderList">返回列表</button>
          </view>
        </view>
        <template v-else>
          <view class="overview-panel__head">
            <view class="overview-panel__brand">
              <LegacyBizIcon title="订单" tone="finance" :size="88" />
              <view class="overview-panel__copy">
                <view class="overview-panel__title-row">
                  <text class="overview-panel__title">{{ detail.orderNo }}</text>
                  <text class="status-tag" :class="`status-tag--${detail.statusTone}`">{{ detail.statusText }}</text>
                </view>
                <text class="overview-panel__subtitle">{{ detail.orderTypeText }} / {{ detail.paymentMethodText }}</text>
              </view>
            </view>
            <view class="overview-panel__action-meta">
              <text class="overview-panel__action-count">{{ enabledActionLabels.length }} 项动作</text>
              <text class="overview-panel__action-hint">{{ actionHintText }}</text>
            </view>
          </view>

          <view class="overview-grid">
            <view v-for="item in overviewRows" :key="item.key" class="overview-stat">
              <text class="overview-stat__label">{{ item.label }}</text>
              <text class="overview-stat__value">{{ item.value }}</text>
            </view>
          </view>

          <view class="notice-strip">
            <text class="notice-strip__label">退款摘要</text>
            <text class="notice-strip__value">{{ detail.refundSummaryText }}</text>
          </view>

          <view class="shortcut-grid">
            <button
              v-for="item in shortcutActions"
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
          <text class="soft-alert__title">订单详情已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ orderStore.detailError }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="openOrderList" @click="openOrderList">返回列表</button>
        </view>
      </view>

      <view v-if="detail && !relatedRoomId" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">订单与房态未建立跳转关系</text>
          <text class="soft-alert__desc">当前订单没有带出可跳转的房间编号，现场排查时需要回到房态看板或订单列表继续定位。</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="openBoardPage" @click="openBoardPage">查看房态看板</button>
          <button class="ghost-btn" @tap="openOrderList" @click="openOrderList">返回订单列表</button>
        </view>
      </view>

      <SectionCard title="当前上下文" subtitle="确认当前订单详情落在哪家门店、哪间房和哪次同步里">
        <view class="kv-list">
          <view v-for="item in contextRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard v-if="detail" title="基础信息" subtitle="门店、房间、创建时间等订单主信息">
        <template #extra>
          <text class="section-badge section-badge--muted">{{ detail.basicInfo.length }} 项信息</text>
        </template>
        <view class="basic-grid">
          <view v-for="item in detail.basicInfo" :key="item.label" class="basic-card">
            <text class="basic-card__label">{{ item.label }}</text>
            <text class="basic-card__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard v-if="detail" title="关联资源" subtitle="从订单快速回到门店现场的房间与预约资源">
        <view class="context-note">
          <text class="context-note__title">联动说明</text>
          <text class="context-note__desc">{{ relationHint }}</text>
        </view>
        <view class="resource-grid">
          <view v-for="item in resourceRows" :key="item.key" class="resource-card">
            <text class="resource-card__label">{{ item.label }}</text>
            <text class="resource-card__value">{{ item.value }}</text>
          </view>
        </view>
        <view class="resource-actions">
          <button class="ghost-btn" :disabled="!relatedRoomId" @tap="openRelatedRoomDetail" @click="openRelatedRoomDetail">查看房态详情</button>
          <button class="ghost-btn" @tap="openOrderList" @click="openOrderList">返回订单列表</button>
        </view>
      </SectionCard>

      <SectionCard v-if="detail" title="金额信息" subtitle="订单金额、实付金额与退款金额统一展示">
        <template #extra>
          <text class="section-badge">{{ detail.amountCards.length }} 个金额字段</text>
        </template>
        <view class="amount-grid">
          <view v-for="item in detail.amountCards" :key="item.key" class="amount-card">
            <text class="amount-card__label">{{ item.label }}</text>
            <text class="amount-card__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard v-if="detail" title="订单动作" :subtitle="actionHintText">
        <template #extra>
          <text v-if="enabledActionLabels.length > 0" class="section-badge">{{ enabledActionLabels.length }} 项可执行</text>
        </template>
        <view class="action-guide-grid">
          <view v-for="item in actionCards" :key="item.key" class="action-guide-card" :class="{ 'action-guide-card--active': item.enabled }">
            <text class="action-guide-card__title">{{ item.title }}</text>
            <text class="action-guide-card__desc">{{ item.desc }}</text>
            <text class="action-guide-card__status">{{ item.enabled ? '当前可执行' : '当前不可执行' }}</text>
          </view>
        </view>
        <view v-if="enabledActionLabels.length > 0" class="action-chip-list">
          <text v-for="item in enabledActionLabels" :key="item" class="action-chip">{{ item }}</text>
        </view>
        <view class="form-row">
          <input v-model="renewMinutes" class="text-input" type="number" placeholder="续时时长（分钟）" />
          <button class="primary-btn" :disabled="orderStore.actionLoading || !actionEnabled('renew')" @tap="handleRenew" @click="handleRenew">续时</button>
        </view>
        <view class="form-row">
          <input v-model="targetRoomId" class="text-input" placeholder="目标房间编号" />
          <button class="primary-btn" :disabled="orderStore.actionLoading || !actionEnabled('change-room')" @tap="handleChangeRoom" @click="handleChangeRoom">换房</button>
        </view>
        <view class="action-grid">
          <button class="ghost-btn" :disabled="orderStore.actionLoading || !actionEnabled('finish')" @tap="handleFinish" @click="handleFinish">结束订单</button>
          <button class="ghost-btn" :disabled="orderStore.actionLoading || !actionEnabled('cancel-reservation')" @tap="handleCancelReservation" @click="handleCancelReservation">取消预约</button>
          <button class="ghost-btn" :disabled="!relatedRoomId" @tap="openRelatedRoomDetail" @click="openRelatedRoomDetail">房态详情</button>
          <button class="ghost-btn" @tap="openOrderList" @click="openOrderList">返回列表</button>
        </view>
        <view class="context-note">
          <text class="context-note__title">动作说明</text>
          <text class="context-note__desc">订单动作执行成功后，会重新同步订单详情与订单列表；如果当前订单绑定了房间，也会联动刷新房态现场数据。</text>
        </view>
      </SectionCard>

      <SectionCard v-if="detail" title="状态时间线" subtitle="查看订单关键状态变化和处理备注">
        <template #extra>
          <text class="section-badge section-badge--muted">{{ detail.timeline.length }} 条记录</text>
        </template>
        <view v-if="detail.timeline.length === 0" class="detail-state">暂无时间线记录。</view>
        <view v-for="item in detail.timeline" :key="item.key" class="timeline-row">
          <text class="timeline-row__title">{{ item.title }}</text>
          <text class="timeline-row__meta">{{ item.statusText }} / {{ item.occurredAt || '暂无时间' }}</text>
          <text v-if="item.note" class="timeline-row__note">{{ item.note }}</text>
        </view>
      </SectionCard>

      <SectionCard v-if="detail" title="续时记录" subtitle="展示续时金额、时段和结果状态">
        <template #extra>
          <text class="section-badge section-badge--muted">{{ detail.renewals.length }} 条记录</text>
        </template>
        <view v-if="detail.renewals.length === 0" class="detail-state">暂无续时记录。</view>
        <view v-for="item in detail.renewals" :key="item.key" class="timeline-row">
          <text class="timeline-row__title">{{ item.title }}</text>
          <text class="timeline-row__meta">{{ item.timeRange }}</text>
          <text class="timeline-row__note">{{ item.amountText }} / {{ item.statusText }}</text>
        </view>
      </SectionCard>

      <SectionCard v-if="detail" title="退款记录" subtitle="如果发生退款，这里展示退款申请与处理结果">
        <template #extra>
          <text class="section-badge section-badge--muted">{{ detail.refunds.length }} 条记录</text>
        </template>
        <view v-if="detail.refunds.length === 0" class="detail-state">暂无退款记录。</view>
        <view v-for="item in detail.refunds" :key="item.key" class="timeline-row">
          <text class="timeline-row__title">{{ item.amountText }}</text>
          <text class="timeline-row__meta">{{ item.statusText }} / {{ item.requestedAt }}</text>
          <text class="timeline-row__note">{{ item.reason }}</text>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.overview-panel,
.section-panel {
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

.overview-panel__head,
.overview-panel__brand,
.overview-panel__copy,
.overview-panel__action-meta,
.section-panel__head {
  display: flex;
}

.overview-panel__head {
  justify-content: space-between;
  gap: 18rpx;
}

.overview-panel__brand {
  flex: 1;
  min-width: 0;
  align-items: center;
  gap: 18rpx;
}

.overview-panel__copy,
.overview-panel__action-meta,
.section-panel__head {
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
  word-break: break-all;
}

.overview-panel__subtitle,
.overview-panel__action-hint {
  font-size: 22rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
}

.overview-panel__action-meta {
  min-width: 180rpx;
  align-items: flex-end;
  text-align: right;
}

.overview-panel__action-count {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.overview-grid,
.basic-grid,
.amount-grid,
.resource-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.overview-stat,
.basic-card,
.amount-card,
.resource-card {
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
.basic-card__label,
.amount-card__label,
.resource-card__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.overview-stat__value,
.basic-card__value,
.amount-card__value,
.resource-card__value {
  font-size: 28rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.5;
}

.notice-strip {
  display: flex;
  justify-content: space-between;
  gap: 20rpx;
  padding: 18rpx 20rpx;
  border-radius: 22rpx;
  background: rgba(255, 245, 236, 0.98);
}

.notice-strip__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.notice-strip__value {
  flex: 1;
  text-align: right;
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.form-row {
  display: flex;
  gap: 16rpx;
}

.text-input {
  flex: 1;
}

.action-guide-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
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

.action-chip-list {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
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

.resource-actions,
.state-block__actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.state-block {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.action-chip {
  padding: 8rpx 16rpx;
  border-radius: 999rpx;
  background: var(--merchant-primary-soft);
  color: var(--merchant-primary);
  font-size: 22rpx;
  font-weight: 600;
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

.action-grid {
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

.timeline-row {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 20rpx;
  border-radius: 22rpx;
  background: rgba(255, 251, 247, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.1);
}

.timeline-row__title {
  font-size: 24rpx;
  font-weight: 700;
}

.timeline-row__meta,
.timeline-row__note {
  font-size: 22rpx;
  color: var(--merchant-muted);
}
</style>
