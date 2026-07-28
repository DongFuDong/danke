<script setup lang="ts">
import { computed, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { deviceApi, orderApi, storeApi, type UserRoomDevice } from '@/api';
import {
  AppPageShell,
  BookingSummaryCard,
  InfoListBlock,
  OrderActionPanel,
  PageErrorState,
  ResultStatusHero,
} from '@/components';
import { toOrderDetailView, type OrderDetailView } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { copyText, navigateTo, showToast } from '@/utils/navigation';
import { readQueryValue } from '@/utils/query';
import { trackEvent } from '@/utils/telemetry';

const detail = ref<OrderDetailView | null>(null);
const orderNo = ref('');
const roomDevices = ref<UserRoomDevice[]>([]);
const deviceLoading = ref(false);
const loadError = ref('');
const storeAddress = ref('');

const timelineRows = computed(() => detail.value?.timeline || []);
const normalizedStatus = computed(() => (detail.value?.status || '').toUpperCase());
const isWaitUse = computed(() => normalizedStatus.value === 'WAIT_USE');
const isInUse = computed(() => normalizedStatus.value === 'IN_USE');
const statusHeroStatus = computed<'success' | 'failed' | 'cancelled' | 'pending'>(() => {
  if (normalizedStatus.value === 'CANCELLED' || normalizedStatus.value === 'REFUNDED') return 'cancelled';
  if (normalizedStatus.value === 'COMPLETED') return 'success';
  return 'pending';
});
const statusDescription = computed(() => {
  if (isWaitUse.value) return '订单已创建成功，按预约时间到店即可开始使用。';
  if (isInUse.value) return '订单正在使用中，可在这里查看设备、续时和分享访客信息。';
  if (normalizedStatus.value === 'COMPLETED') return '订单已完成，可查看金额、团购券和使用记录。';
  if (normalizedStatus.value === 'CANCELLED') return '订单已经取消，如需继续预订可重新下单。';
  return '订单状态以门店和系统实时回写为准。';
});
const summaryRows = computed(() => {
  if (!detail.value) return [];
  return [
    { label: '门店', value: detail.value.storeName },
    { label: '房间', value: detail.value.roomName },
    { label: '预约时间', value: detail.value.bookingTimeText },
    { label: '支付方式', value: detail.value.paymentMethodText },
  ];
});
const useTips = computed(() => {
  const rows: Array<{ label: string; value: string }> = [];
  if (storeAddress.value) rows.push({ label: '到店地址', value: storeAddress.value });
  if (detail.value?.contactMobile) rows.push({ label: '门店电话', value: detail.value.contactMobile });
  if (detail.value?.shareVisitorCount) rows.push({ label: '分享访客', value: `${detail.value.shareVisitorCount} 位` });
  if (detail.value?.renewalCount) rows.push({ label: '续时次数', value: `${detail.value.renewalCount} 次` });
  return rows;
});
const thirdPartyRows = computed(() => {
  if (!detail.value?.thirdPartyCoupon) return [];
  return [
    { label: '平台', value: detail.value.thirdPartyCoupon.channelType },
    { label: '团购标题', value: detail.value.thirdPartyCoupon.title },
    { label: '券码', value: detail.value.thirdPartyCoupon.voucherCode },
    { label: '核销说明', value: detail.value.thirdPartyCoupon.precheckMessage },
  ];
});

async function loadDetail(currentOrderNo: string) {
  try {
    const response = await orderApi.detail(currentOrderNo);
    detail.value = toOrderDetailView(response);
    loadError.value = '';
    await Promise.all([loadRoomDevices(), loadStoreSnapshot()]);
  } catch (error) {
    detail.value = null;
    roomDevices.value = [];
    loadError.value = error instanceof Error ? error.message : '订单详情加载失败';
  }
}

async function loadRoomDevices() {
  if (!detail.value?.roomId) {
    roomDevices.value = [];
    return;
  }

  deviceLoading.value = true;
  try {
    const response = await deviceApi.listRoomDevices(detail.value.roomId, {
      store_id: detail.value.storeId || undefined,
    });
    roomDevices.value = response.items;
  } catch {
    roomDevices.value = [];
  } finally {
    deviceLoading.value = false;
  }
}

async function loadStoreSnapshot() {
  if (!detail.value?.storeId) return;
  try {
    const store = await storeApi.detail(detail.value.storeId);
    storeAddress.value = String(store.address || '');
  } catch {
    storeAddress.value = '';
  }
}

async function copyOrderNo() {
  const success = await copyText(orderNo.value || detail.value?.orderNo || '');
  showToast(success ? '订单号已复制' : '复制失败');
}

function openMapHint() {
  if (!storeAddress.value) {
    showToast('当前门店地址待确认，请先联系门店');
    return;
  }
  showToast(`请根据门店地址到店：${storeAddress.value}`);
}

function handleAction(actionKey: string) {
  if (!detail.value) return;

  if (['renew', 'renewal', 'create_order_renewal'].includes(actionKey)) {
    navigateTo(`${USER_APP_ROUTES.orderRenewal}?order_no=${encodeURIComponent(detail.value.orderNo)}`);
    return;
  }

  if (['share', 'share_visitors'].includes(actionKey)) {
    navigateTo(`${USER_APP_ROUTES.mediaShareVisitors}?order_no=${encodeURIComponent(detail.value.orderNo)}`);
    return;
  }

  if (['finish', 'confirm_finish'].includes(actionKey)) {
    showToast('提前离店入口后续接正式动作，本轮先保留说明与回流。');
    return;
  }

  if (actionKey === 'open_door') {
    showToast('开门动作以后端实时设备状态为准。');
  }
}

onLoad((query) => {
  orderNo.value = readQueryValue(query, 'order_no') || '';
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.orderDetail,
    orderNo: orderNo.value,
  });
  if (orderNo.value) {
    void loadDetail(orderNo.value);
  }
});
</script>

<template>
  <AppPageShell title="订单详情" showBack>
    <PageErrorState v-if="loadError && !detail" title="订单详情加载失败" :description="loadError" />
    <template v-else-if="detail">
      <view class="page-panel notice-bar">
        <view>关注服务号可接收订单动态通知</view>
        <view class="notice-bar__button" @tap="copyOrderNo">复制订单号</view>
      </view>

      <ResultStatusHero
        :status="statusHeroStatus"
        :title="detail.statusText"
        :description="statusDescription"
        :amount-text="detail.summaryAmount"
      />

      <BookingSummaryCard :title="detail.storeName" :subtitle="detail.roomName" :rows="summaryRows" />
      <InfoListBlock v-if="detail.amountDetailRows.length" title="金额信息" :rows="detail.amountDetailRows" />
      <InfoListBlock v-if="thirdPartyRows.length" title="第三方团购券" :rows="thirdPartyRows" />
      <InfoListBlock v-if="useTips.length" title="到店与使用" :rows="useTips" />

      <view class="page-panel detail-section">
        <view class="page-divider-title">订单时间线</view>
        <view v-if="timelineRows.length === 0" class="detail-subtle">当前订单暂无更多状态记录</view>
        <view v-for="item in timelineRows" :key="item.key" class="timeline-row">
          <view class="timeline-row__title">{{ item.title }}</view>
          <view class="timeline-row__time">{{ item.occurredAt }}</view>
        </view>
      </view>

      <view class="page-panel detail-section">
        <view class="page-divider-title">房间设备</view>
        <view v-if="deviceLoading" class="detail-subtle">正在加载房间设备...</view>
        <view v-else-if="roomDevices.length === 0" class="detail-subtle">当前房间暂无可展示设备</view>
        <view v-else class="device-list">
          <view v-for="device in roomDevices" :key="String(device.id || device.device_id)" class="device-row">
            <view class="device-row__name">{{ device.device_name || device.name || '未命名设备' }}</view>
            <view class="device-row__sub">{{ device.status_text || device.status || '状态待确认' }}</view>
          </view>
        </view>
      </view>

      <OrderActionPanel :actions="detail.actionChips" @action="handleAction" />

      <view class="page-panel detail-links">
        <view class="detail-links__item" @tap="openMapHint">查看到店路线</view>
        <view class="detail-links__item" @tap="navigateTo(`${USER_APP_ROUTES.mediaShareVisitors}?order_no=${encodeURIComponent(detail.orderNo)}`)">查看分享访客</view>
        <view class="detail-links__item" @tap="navigateTo(USER_APP_ROUTES.meRecharge)">去充值余额</view>
      </view>

      <view v-if="isWaitUse" class="detail-bottom-tip">当前订单待到店，门店确认后即可开始使用。</view>
      <view v-else-if="isInUse" class="detail-bottom-tip">当前订单使用中，如需续时或提前离店，请以页面动作和门店确认为准。</view>
    </template>
  </AppPageShell>
</template>

<style scoped lang="scss">
.notice-bar,
.detail-section,
.detail-links,
.detail-bottom-tip {
  margin-bottom: 18rpx;
  border-radius: 24rpx;
}

.notice-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  padding: 16rpx 22rpx;
  color: #ff9a00;
  font-size: 26rpx;
  font-weight: 700;
}

.notice-bar__button {
  min-width: 140rpx;
  min-height: 56rpx;
  padding: 0 18rpx;
  border: 2rpx solid #ffb327;
  border-radius: 16rpx;
  display: flex;
  align-items: center;
  justify-content: center;
}

.detail-section,
.detail-links {
  padding: 26rpx 24rpx;
}

.detail-subtle,
.timeline-row__time,
.device-row__sub,
.detail-bottom-tip {
  color: #8a8a8a;
  font-size: 24rpx;
}

.timeline-row,
.device-row,
.detail-links__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  padding: 18rpx 0;
  border-bottom: 1rpx solid #f0ebe6;
}

.timeline-row:last-child,
.device-row:last-child,
.detail-links__item:last-child {
  border-bottom: none;
}

.timeline-row__title,
.device-row__name,
.detail-links__item {
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}

.detail-bottom-tip {
  padding: 24rpx;
  background: #fff7ea;
  line-height: 1.6;
}
</style>
