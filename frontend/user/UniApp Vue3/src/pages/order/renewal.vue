<script setup lang="ts">
import { computed, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { orderApi } from '@/api';
import { AppPageShell, BookingSummaryCard, PageErrorState } from '@/components';
import { useMemberAssetStore, usePaymentDraftStore } from '@/stores';
import { formatAmount, toOrderDetailView, type OrderDetailView } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, redirectTo, showModal, showToast } from '@/utils/navigation';
import { readQueryValue } from '@/utils/query';
import { trackEvent } from '@/utils/telemetry';

const paymentDraftStore = usePaymentDraftStore();
const memberAssetStore = useMemberAssetStore();
const orderNo = ref('');
const detail = ref<OrderDetailView | null>(null);
const loading = ref(false);
const submitting = ref(false);
const selectedMinutes = ref(60);
const selectedChannel = ref<'wechat' | 'balance'>('wechat');
const errorMessage = ref('');

const durationOptions = [
  { minutes: 30, label: '30 分钟' },
  { minutes: 60, label: '1 小时' },
  { minutes: 120, label: '2 小时' },
];

const selectedDurationText = computed(() => durationOptions.find((item) => item.minutes === selectedMinutes.value)?.label || '1 小时');
const estimatedAmountText = computed(() => formatAmount(Math.max(0, selectedMinutes.value / 60) * 30));
const balanceEnabled = computed(() => memberAssetStore.walletBalance >= Math.max(0, selectedMinutes.value / 60) * 30);
const summaryRows = computed(() => {
  if (!detail.value) return [];
  return [
    { label: '门店', value: detail.value.storeName },
    { label: '房间', value: detail.value.roomName },
    { label: '当前时段', value: detail.value.bookingTimeText },
    { label: '本次续时', value: selectedDurationText.value },
  ];
});

async function loadDetail() {
  if (!orderNo.value) {
    return;
  }

  loading.value = true;
  try {
    const response = await orderApi.detail(orderNo.value);
    detail.value = toOrderDetailView(response);
    errorMessage.value = '';
  } catch (error) {
    detail.value = null;
    errorMessage.value = error instanceof Error ? error.message : '续时信息加载失败';
  } finally {
    loading.value = false;
  }
}

async function submitRenewal() {
  if (!orderNo.value) {
    showToast('缺少订单号，无法续时');
    return;
  }

  if (selectedChannel.value === 'balance' && !balanceEnabled.value) {
    navigateTo(USER_APP_ROUTES.meRecharge);
    return;
  }

  submitting.value = true;
  try {
    const renewal = await orderApi.renew(orderNo.value, {
      duration_minutes: selectedMinutes.value,
      channel: selectedChannel.value,
    });

    const resourceNo = String(
      renewal.renewal_no
        || renewal.renewalNo
        || renewal.resource_no
        || renewal.resourceNo
        || orderNo.value,
    );

    paymentDraftStore.setDraft({
      scene: 'order_renewal',
      resourceType: 'order_renewal',
      resourceNo,
      orderNo: orderNo.value,
      reservationNo: '',
      selectedChannel: selectedChannel.value,
      paymentIntent: renewal.payment_intent || null,
      payStatus: 'idle',
      lastError: '',
      resultScene: 'pending',
    });

    trackEvent('payment_launch', {
      pageRoute: USER_APP_ROUTES.orderRenewal,
      orderNo: orderNo.value,
      paymentChannel: selectedChannel.value,
      durationMinutes: selectedMinutes.value,
    });

    await showModal({
      title: '续时已提交',
      content: '续时支付单已经创建，支付完成后请返回订单详情查看最新结束时间。',
      showCancel: false,
      confirmText: '查看订单',
    });
    redirectTo(`${USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo.value)}`);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '续时提交失败');
  } finally {
    submitting.value = false;
  }
}

function backToDetail() {
  if (!orderNo.value) {
    navigateTo(USER_APP_ROUTES.order);
    return;
  }

  navigateTo(`${USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo.value)}`);
}

onLoad((query) => {
  orderNo.value = readQueryValue(query, 'order_no') || '';
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.orderRenewal,
    orderNo: orderNo.value,
  });
  void loadDetail();
});
</script>

<template>
  <AppPageShell title="订单续时" showBack>
    <PageErrorState v-if="errorMessage && !detail" :description="errorMessage" />
    <template v-else-if="detail">
      <BookingSummaryCard :title="detail.storeName" :subtitle="detail.roomName" :rows="summaryRows" />

      <view class="page-panel renewal-section">
        <view class="page-divider-title">选择续时时长</view>
        <view class="duration-grid">
          <view
            v-for="item in durationOptions"
            :key="item.minutes"
            class="duration-grid__item"
            :class="{ 'duration-grid__item--active': selectedMinutes === item.minutes }"
            @tap="selectedMinutes = item.minutes"
          >
            {{ item.label }}
          </view>
        </view>
      </view>

      <view class="page-panel renewal-section">
        <view class="page-divider-title">支付方式</view>
        <view class="pay-channels">
          <button class="pay-channel" :class="{ 'pay-channel--active': selectedChannel === 'wechat' }" @tap="selectedChannel = 'wechat'">
            微信支付
          </button>
          <button class="pay-channel" :class="{ 'pay-channel--active': selectedChannel === 'balance' }" @tap="selectedChannel = 'balance'">
            余额支付
          </button>
        </view>
        <view v-if="!balanceEnabled" class="renewal-helper">
          <view class="renewal-helper__text">当前余额不足以支付续时费用，可先去充值再返回续时。</view>
          <view class="renewal-helper__action" @tap="navigateTo(USER_APP_ROUTES.meRecharge)">去充值</view>
        </view>
      </view>

      <view class="renewal-footer">
        <view>
          <view class="renewal-footer__amount">预计 {{ estimatedAmountText }}</view>
          <view class="renewal-footer__duration">续时 {{ selectedDurationText }}</view>
        </view>
        <view class="renewal-footer__actions">
          <button class="button-ghost renewal-footer__button" @tap="backToDetail">返回订单</button>
          <button class="button-primary renewal-footer__button" :disabled="loading || submitting" @tap="submitRenewal">
            {{ submitting ? '提交中' : '确认续时' }}
          </button>
        </view>
      </view>
    </template>
  </AppPageShell>
</template>

<style scoped lang="scss">
.renewal-section {
  margin-top: 18rpx;
  padding: 26rpx 24rpx;
}

.duration-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16rpx;
}

.duration-grid__item {
  min-height: 90rpx;
  border: 2rpx solid #e4e7ee;
  border-radius: 18rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #333333;
  font-size: 28rpx;
  font-weight: 800;
  background: #ffffff;
}

.duration-grid__item--active {
  border-color: #ff9f0f;
  background: #fff7e6;
  color: #ff9f0f;
}

.pay-channels {
  display: flex;
  gap: 16rpx;
}

.pay-channel {
  flex: 1;
  min-height: 84rpx;
  border: 1rpx solid #f1ebe2;
  border-radius: 22rpx;
  background: #ffffff;
  color: #5f5953;
  font-size: 28rpx;
  font-weight: 700;
}

.pay-channel--active {
  border-color: #ffb327;
  background: #fff2dd;
  color: #ff9800;
}

.renewal-helper {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  margin-top: 18rpx;
  padding: 18rpx 20rpx;
  border-radius: 20rpx;
  background: #fff7ea;
}

.renewal-helper__text {
  color: #8b8079;
  font-size: 24rpx;
  line-height: 1.6;
}

.renewal-helper__action {
  color: #ef5a36;
  font-size: 24rpx;
  font-weight: 800;
}

.renewal-footer {
  position: sticky;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20rpx;
  margin-top: 24rpx;
  padding: 28rpx 8rpx 12rpx;
  background: linear-gradient(180deg, rgba(246, 243, 240, 0) 0%, #f6f3f0 18%, #f6f3f0 100%);
}

.renewal-footer__amount {
  color: #ff9800;
  font-size: 32rpx;
  font-weight: 900;
}

.renewal-footer__duration {
  margin-top: 8rpx;
  color: #8b8079;
  font-size: 24rpx;
}

.renewal-footer__actions {
  display: flex;
  gap: 12rpx;
}

.renewal-footer__button {
  min-width: 140rpx;
  min-height: 82rpx;
  border-radius: 999rpx;
  font-size: 26rpx;
  font-weight: 700;
}
</style>
