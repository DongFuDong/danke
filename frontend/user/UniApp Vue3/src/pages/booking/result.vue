<script setup lang="ts">
import { computed, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { bookingApi } from '@/api';
import {
  AppPageShell,
  BookingSummaryCard,
  InfoListBlock,
  PageErrorState,
  ResultStatusHero,
} from '@/components';
import { useBookingDraftStore, usePaymentDraftStore } from '@/stores';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { resolveOrderNoFromBookingAction } from '@/utils/bookingFlow';
import { redirectTo, switchTab } from '@/utils/navigation';
import { readQueryValue } from '@/utils/query';
import { trackEvent } from '@/utils/telemetry';

const paymentDraftStore = usePaymentDraftStore();
const bookingDraftStore = useBookingDraftStore();

const status = ref<'success' | 'failed' | 'cancelled' | 'pending'>('pending');
const reservationNo = ref('');
const errorMessage = ref('');
const detailSummary = ref<Array<{ label: string; value: string }>>([]);

const statusTitle = computed(() => {
  if (status.value === 'success') return '预约成功';
  if (status.value === 'cancelled') return '支付已取消';
  if (status.value === 'failed') return '预约失败';
  return '订单处理中';
});

const statusDescription = computed(() => {
  if (status.value === 'success') return '订单已经创建成功，可以前往订单详情查看最新状态。';
  if (status.value === 'cancelled') return '当前订单尚未完成支付，你可以返回订单列表继续处理。';
  if (status.value === 'failed') return paymentDraftStore.lastError || '本次预约未完成，请返回重试。';
  return '正在等待订单结果回写，请稍候。';
});

const amountText = computed(() => bookingDraftStore.lastPreview ? `¥${bookingDraftStore.lastPreview.payableAmount.toFixed(2)}` : '');
const summaryRows = computed(() => {
  const draft = bookingDraftStore.draft;
  if (!draft) return [];
  return [
    { label: '门店', value: draft.storeName || '门店待确认' },
    { label: '房间', value: draft.roomName || '房间待确认' },
    { label: '预约日期', value: draft.bookingDate || '待确认' },
    { label: '预约时段', value: draft.startAt && draft.endAt ? `${draft.startAt.slice(11, 16)} ~ ${draft.endAt.slice(11, 16)}` : '待确认' },
  ];
});
const thirdPartyRows = computed(() => {
  const coupon = bookingDraftStore.draft?.thirdPartyCouponContext;
  if (!coupon) return [];
  return [
    { label: '平台', value: coupon.channelType },
    { label: '标题', value: coupon.title },
    { label: '券码', value: coupon.voucherCode },
    { label: '核销结果', value: coupon.precheckMessage || '以订单详情为准' },
  ];
});

async function resolveDetail() {
  if (!reservationNo.value) {
    status.value = paymentDraftStore.payStatus === 'failed' ? 'failed' : status.value;
    return;
  }

  try {
    const detail = await bookingApi.getBookingDetail(reservationNo.value);
    const orderNo = resolveOrderNoFromBookingAction({
      detail,
      reservation: detail.reservation,
      payment_intent: null,
    });

    detailSummary.value = [
      { label: '预约号', value: detail.reservation?.reservation_no || reservationNo.value },
      { label: '门店', value: String(detail.display?.storeName || detail.display?.store_name || '门店待确认') },
      { label: '房间', value: String(detail.display?.roomName || detail.display?.room_name || '房间待确认') },
      { label: '状态', value: String(detail.display?.statusText || detail.display?.status_text || '处理中') },
    ];

    if (orderNo) {
      paymentDraftStore.setDraft({
        orderNo,
        payStatus: 'success',
        resultScene: 'success',
      });
      status.value = 'success';
      trackEvent('payment_success', {
        pageRoute: USER_APP_ROUTES.bookingResult,
        reservationNo: reservationNo.value,
        orderNo,
      });
      return;
    }

    if (detail.reservation.status === 'PENDING_PAYMENT') {
      status.value = 'cancelled';
      paymentDraftStore.setDraft({
        payStatus: 'cancelled',
        resultScene: 'cancelled',
      });
      return;
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : '结果查询失败';
    status.value = paymentDraftStore.payStatus === 'failed' ? 'failed' : status.value;
  }
}

function primaryAction() {
  if (status.value === 'success' && paymentDraftStore.orderNo) {
    redirectTo(`${USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(paymentDraftStore.orderNo)}`);
    return;
  }

  if (status.value === 'pending' && paymentDraftStore.orderNo) {
    redirectTo(`${USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(paymentDraftStore.orderNo)}`);
    return;
  }

  if (status.value === 'failed' || status.value === 'cancelled') {
    redirectTo(`${USER_APP_ROUTES.booking}?store_id=${encodeURIComponent(bookingDraftStore.draft?.storeId || '')}&room_id=${encodeURIComponent(bookingDraftStore.draft?.roomId || '')}`);
    return;
  }

  switchTab(USER_APP_ROUTES.order);
}

function secondaryAction() {
  if (status.value === 'success') {
    switchTab(USER_APP_ROUTES.home);
    return;
  }

  switchTab(USER_APP_ROUTES.order);
}

const primaryText = computed(() => {
  if (status.value === 'success') return '查看订单详情';
  if (status.value === 'failed' || status.value === 'cancelled') return '重新预约';
  return '查看订单状态';
});

const secondaryText = computed(() => (status.value === 'success' ? '继续逛门店' : '返回订单列表'));

onLoad((query) => {
  const queryStatus = readQueryValue(query, 'status');
  if (queryStatus === 'success' || queryStatus === 'failed' || queryStatus === 'cancelled' || queryStatus === 'pending') {
    status.value = queryStatus;
  } else if (paymentDraftStore.resultScene === 'success' || paymentDraftStore.resultScene === 'failed' || paymentDraftStore.resultScene === 'cancelled' || paymentDraftStore.resultScene === 'pending') {
    status.value = paymentDraftStore.resultScene as typeof status.value;
  }

  reservationNo.value = readQueryValue(query, 'reservation_no') || paymentDraftStore.reservationNo;
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.bookingResult,
    reservationNo: reservationNo.value,
    orderNo: paymentDraftStore.orderNo,
    status: status.value,
  });
  void resolveDetail();
});
</script>

<template>
  <AppPageShell title="预约结果" subtitle="结果页会根据订单状态给出下一步入口" showBack>
    <PageErrorState v-if="errorMessage" :description="errorMessage" />
    <template v-else>
      <ResultStatusHero :status="status" :title="statusTitle" :description="statusDescription" :amount-text="amountText" />
      <BookingSummaryCard
        v-if="summaryRows.length"
        :title="bookingDraftStore.draft?.storeName || '预约信息'"
        :subtitle="bookingDraftStore.draft?.roomName || '房间待确认'"
        :rows="summaryRows"
      />
      <InfoListBlock v-if="detailSummary.length" title="预约回写信息" :rows="detailSummary" />
      <InfoListBlock v-if="thirdPartyRows.length" title="第三方团购券" :rows="thirdPartyRows" />

      <view class="result-actions">
        <button class="button-primary result-actions__button" @tap="primaryAction">{{ primaryText }}</button>
        <button class="button-ghost result-actions__button" @tap="secondaryAction">{{ secondaryText }}</button>
      </view>
    </template>
  </AppPageShell>
</template>

<style scoped lang="scss">
.result-actions {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  margin-top: 20rpx;
}

.result-actions__button {
  min-height: 92rpx;
  border-radius: 999rpx;
  font-size: 28rpx;
  font-weight: 700;
}
</style>
