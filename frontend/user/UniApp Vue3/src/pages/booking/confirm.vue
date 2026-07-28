<script setup lang="ts">
import { computed, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { benefitApi, bookingApi, type Coupon } from '@/api';
import {
  AppPageShell,
  BookingSummaryCard,
  CouponCompactCard,
  PageEmptyState,
  PageErrorState,
  PageSectionCard,
} from '@/components';
import { useBookingDraftStore, useMemberAssetStore, usePaymentDraftStore } from '@/stores';
import { formatAmount, toCouponCard, toPriceTrialResult } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { resolveOrderNoFromBookingAction } from '@/utils/bookingFlow';
import { openCouponTab } from '@/utils/couponNavigation';
import { navigateTo, redirectTo, showModal, showToast } from '@/utils/navigation';
import { readQueryValue } from '@/utils/query';
import { trackEvent } from '@/utils/telemetry';
import { usePageState, useRequestStatus } from '@/hooks';

const bookingDraftStore = useBookingDraftStore();
const memberAssetStore = useMemberAssetStore();
const paymentDraftStore = usePaymentDraftStore();
const pageState = usePageState();
const requestStatus = useRequestStatus();

const availableCoupons = ref<Coupon[]>([]);
const selectedChannel = ref<'wechat' | 'balance'>('wechat');
const showNotice = ref(false);

const draft = computed(() => bookingDraftStore.draft);
const thirdPartyCoupon = computed(() => draft.value?.thirdPartyCouponContext || null);
const selectedCouponTitle = computed(() => {
  if (!draft.value?.selectedCouponIds.length) return '选择优惠券';

  const current = availableCoupons.value.find((item) => {
    const id = String(item.id || item.member_card_id || '');
    return draft.value?.selectedCouponIds.includes(id);
  });

  return current ? toCouponCard(current).title : `已选 ${draft.value.selectedCouponIds.length} 张`;
});
const totalAmountText = computed(() => bookingDraftStore.lastPreview ? formatAmount(bookingDraftStore.lastPreview.payableAmount) : '¥0.00');
const discountAmountText = computed(() => {
  if (!bookingDraftStore.lastPreview) return '¥0.00';
  const discount = Math.max(0, bookingDraftStore.lastPreview.totalAmount - bookingDraftStore.lastPreview.payableAmount);
  return formatAmount(discount);
});
const payableAmount = computed(() => bookingDraftStore.lastPreview?.payableAmount ?? 0);
const balancePayEnabled = computed(() => memberAssetStore.walletBalance >= payableAmount.value && payableAmount.value > 0);

function parseLocalDateTime(value: string): number {
  const timestamp = new Date(value.replace(' ', 'T')).getTime();
  return Number.isFinite(timestamp) ? timestamp : 0;
}

const draftDurationMinutes = computed(() => {
  if (!draft.value) return 0;
  const startTime = parseLocalDateTime(draft.value.startAt);
  const endTime = parseLocalDateTime(draft.value.endAt);
  if (!startTime || !endTime || endTime <= startTime) return 0;
  return Math.round((endTime - startTime) / 60000);
});

const durationText = computed(() => {
  const minutes = draftDurationMinutes.value;
  const hours = Math.floor(minutes / 60);
  const restMinutes = minutes % 60;
  if (hours > 0 && restMinutes > 0) return `共 ${hours} 小时 ${restMinutes} 分钟`;
  if (hours > 0) return `共 ${hours} 小时`;
  return `共 ${Math.max(1, restMinutes)} 分钟`;
});

const summaryRows = computed(() => {
  if (!draft.value) return [];

  return [
    { label: '开始时间', value: draft.value.startAt.slice(11, 16) },
    { label: '结束时间', value: draft.value.endAt.slice(11, 16) },
    { label: '预约时长', value: durationText.value },
    { label: '预约日期', value: draft.value.bookingDate },
  ];
});

async function loadData() {
  if (!draft.value) {
    pageState.setError('缺少预约草稿，请重新选择时段');
    return;
  }

  pageState.setLoading(true);
  pageState.setError('');

  try {
    const [preview, couponList] = await Promise.all([
      bookingApi.previewBookingPrice(draft.value.roomId, {
        start_at: draft.value.startAt,
        duration_minutes: draftDurationMinutes.value,
        package_plan_id: draft.value.packagePlanId || undefined,
      }),
      benefitApi.listCoupons({
        store_id: draft.value.storeId,
        status: 'ACTIVE',
      }).catch(() => ({ items: [] })),
    ]);

    bookingDraftStore.setLastPreview(toPriceTrialResult(preview));
    availableCoupons.value = couponList.items;
    pageState.setEmpty(false);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '确认页加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

function toggleCoupon(couponId: string) {
  if (!draft.value) return;
  if (thirdPartyCoupon.value) {
    showToast('第三方团购券和普通优惠券暂不支持叠加');
    return;
  }

  const exists = draft.value.selectedCouponIds.includes(couponId);
  bookingDraftStore.patchDraft({
    selectedCouponIds: exists ? draft.value.selectedCouponIds.filter((item) => item !== couponId) : [couponId],
  });
}

async function submitBooking() {
  if (!draft.value) {
    showToast('缺少预约信息');
    return;
  }

  await requestStatus.wrap(async () => {
    try {
      const createAction = await bookingApi.createBooking({
        store_id: draft.value.storeId,
        room_id: draft.value.roomId,
        start_at: draft.value.startAt,
        end_at: draft.value.endAt,
        package_plan_id: draft.value.packagePlanId || undefined,
        member_card_id: draft.value.memberCardId || undefined,
        card_id: thirdPartyCoupon.value ? undefined : (draft.value.selectedCouponIds[0] || undefined),
        wallet_amount: draft.value.walletAmount || undefined,
        third_party_coupon: thirdPartyCoupon.value ? {
          voucher_code: thirdPartyCoupon.value.voucherCode,
          channel_type: thirdPartyCoupon.value.channelType,
          verify_id: thirdPartyCoupon.value.verifyId,
          idempotency_key: `reservation-${Date.now()}-${thirdPartyCoupon.value.voucherCode}`,
          reservation_context: thirdPartyCoupon.value.precheckSnapshot,
        } : undefined,
      });

      const reservationNo = createAction.reservation?.reservationNo || createAction.reservation?.reservation_no;
      if (!reservationNo) throw new Error('预约创建成功但未返回预约号');

      const paymentAction = await bookingApi.createBookingPayment(reservationNo, {
        channel: selectedChannel.value,
        member_card_id: draft.value.memberCardId || undefined,
        card_id: thirdPartyCoupon.value ? undefined : (draft.value.selectedCouponIds[0] || undefined),
        wallet_amount: draft.value.walletAmount || undefined,
      });

      const orderNo = resolveOrderNoFromBookingAction(paymentAction) || resolveOrderNoFromBookingAction(createAction);

      paymentDraftStore.setDraft({
        scene: 'reservation',
        resourceType: 'booking',
        resourceNo: reservationNo,
        reservationNo,
        orderNo,
        selectedChannel: selectedChannel.value,
        paymentIntent: paymentAction.payment_intent || null,
        payStatus: orderNo ? 'success' : 'idle',
        lastError: '',
        resultScene: orderNo ? 'success' : 'pending',
      });

      if (orderNo) {
        trackEvent('payment_success', {
          pageRoute: USER_APP_ROUTES.bookingConfirm,
          storeId: draft.value.storeId,
          reservationNo,
          orderNo,
          paymentChannel: selectedChannel.value,
          thirdPartyCoupon: Boolean(thirdPartyCoupon.value),
        });
        bookingDraftStore.clear();
        redirectTo(`${USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`);
        return;
      }

      redirectTo(`${USER_APP_ROUTES.bookingResult}?reservation_no=${encodeURIComponent(reservationNo)}&status=pending`);
    } catch (error) {
      paymentDraftStore.setDraft({
        payStatus: 'failed',
        lastError: error instanceof Error ? error.message : '下单失败',
        resultScene: 'failed',
      });

      await showModal({
        title: '提示',
        content: error instanceof Error ? error.message : '当前不允许预约',
        showCancel: false,
        confirmText: '确定',
      });

      throw error;
    }
  });
}

function goBackToBooking() {
  navigateTo(`${USER_APP_ROUTES.booking}?store_id=${encodeURIComponent(draft.value?.storeId || '')}&room_id=${encodeURIComponent(draft.value?.roomId || '')}`);
}

function openRechargeCenter() {
  navigateTo(USER_APP_ROUTES.meRecharge);
}

function openCouponCenter() {
  openCouponTab('coupon');
}

function openGrouponExchange() {
  openCouponTab('exchange');
}

function openNotice() {
  showNotice.value = true;
}

function closeNotice() {
  showNotice.value = false;
}

onLoad((query) => {
  const roomId = readQueryValue(query, 'room_id');
  if (roomId && draft.value && draft.value.roomId !== roomId) {
    pageState.setError('预约房间已变化，请重新选择时段');
    return;
  }

  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.bookingConfirm,
    storeId: draft.value?.storeId || readQueryValue(query, 'store_id'),
    orderNo: paymentDraftStore.orderNo,
    reservationNo: paymentDraftStore.reservationNo,
    thirdPartyCoupon: Boolean(thirdPartyCoupon.value),
  });
  void loadData();
});
</script>

<template>
  <AppPageShell title="确认下单" subtitle="核对预约时段、优惠券和支付方式，然后提交订单。">
    <PageErrorState v-if="pageState.error.value" :description="pageState.error.value" />
    <PageEmptyState v-else-if="!draft" title="预约草稿不存在" description="请先回到预约页面重新选择时段。" />
    <template v-else>
      <BookingSummaryCard :title="draft.storeName" :subtitle="draft.roomName" :rows="summaryRows" />

      <view class="page-panel important-card" @tap="openNotice">
        <view class="important-card__badge">!</view>
        <view class="important-card__content">
          <view class="important-card__title">重要提示</view>
          <view class="important-card__desc">预约规则、到店时间、取消与退款说明请在下单前确认</view>
        </view>
        <view class="important-card__action">查看</view>
      </view>

      <PageSectionCard title="第三方团购券" :description="thirdPartyCoupon ? thirdPartyCoupon.title : '未使用'">
        <view v-if="thirdPartyCoupon" class="groupon-panel">
          <view class="groupon-panel__row">平台：{{ thirdPartyCoupon.channelType }}</view>
          <view class="groupon-panel__row">券码：{{ thirdPartyCoupon.voucherCode }}</view>
          <view class="groupon-panel__row">预计金额：{{ thirdPartyCoupon.amountText }}</view>
          <view class="groupon-panel__row">说明：{{ thirdPartyCoupon.precheckMessage }}</view>
          <view class="groupon-panel__hint">点击确认预约后，系统才会进行最终核销。</view>
        </view>
        <view v-else class="action-hint-card">
          <view class="action-hint-card__content">
            <view class="action-hint-card__title">未选择第三方团购券</view>
            <view class="action-hint-card__desc">如需使用美团、抖音或大众点评团购券，请先去预检。</view>
          </view>
          <view class="action-hint-card__actions">
            <button class="action-hint-card__primary" @tap="openGrouponExchange">去核销</button>
          </view>
        </view>
      </PageSectionCard>

      <PageSectionCard title="优惠礼券" :description="selectedCouponTitle">
        <view v-if="availableCoupons.length > 0 && !thirdPartyCoupon" class="coupon-list">
          <CouponCompactCard
            v-for="coupon in availableCoupons"
            :key="String(coupon.id || coupon.member_card_id)"
            :card="toCouponCard(coupon)"
            compact
            :primary-text="draft.selectedCouponIds.includes(String(coupon.id || coupon.member_card_id)) ? '已选择' : '选择'"
            @tap="toggleCoupon(String(coupon.id || coupon.member_card_id))"
          />
        </view>
        <view v-else class="action-hint-card">
          <view class="action-hint-card__content">
            <view class="action-hint-card__title">{{ thirdPartyCoupon ? '当前已使用第三方团购券' : '当前暂无可用优惠券' }}</view>
            <view class="action-hint-card__desc">
              {{ thirdPartyCoupon ? '第三方团购券暂不支持叠加普通优惠券。' : '可以去卡券中心查看可购买券。' }}
            </view>
          </view>
          <view v-if="!thirdPartyCoupon" class="action-hint-card__actions">
            <button class="action-hint-card__ghost" @tap="openCouponCenter">去买券</button>
          </view>
        </view>
      </PageSectionCard>

      <PageSectionCard title="支付方式" :description="`当前余额 ${memberAssetStore.summary.balanceText}`">
        <view class="pay-channels">
          <button class="pay-channel" :class="{ 'pay-channel--active': selectedChannel === 'wechat' }" @tap="selectedChannel = 'wechat'">微信支付</button>
          <button
            class="pay-channel"
            :class="{ 'pay-channel--active': selectedChannel === 'balance', 'pay-channel--disabled': !balancePayEnabled }"
            @tap="balancePayEnabled ? (selectedChannel = 'balance') : openRechargeCenter()"
          >
            余额支付
          </button>
        </view>
        <view v-if="!balancePayEnabled" class="pay-helper-row">
          <view class="pay-helper-row__text">余额不足以支付当前订单，先去充值后可直接用余额抵扣。</view>
          <view class="pay-helper-row__action" @tap="openRechargeCenter">去充值</view>
        </view>
      </PageSectionCard>

      <view class="confirm-footer">
        <view>
          <view class="confirm-footer__amount">合计：{{ totalAmountText }}</view>
          <view class="confirm-footer__duration">优惠抵扣 {{ discountAmountText }} · {{ durationText }}</view>
        </view>
        <view class="confirm-footer__actions">
          <button class="button-ghost footer-button" @tap="goBackToBooking">返回修改</button>
          <button class="button-primary footer-button" @tap="submitBooking">确认预约</button>
        </view>
      </view>

      <view v-if="showNotice" class="notice-mask" @tap="closeNotice">
        <view class="notice-dialog" @tap.stop>
          <view class="notice-dialog__title">重要提示</view>
          <view class="notice-dialog__line">1. 预约时段、价格、可用房间和权益抵扣以后端返回结果为准。</view>
          <view class="notice-dialog__line">2. 第三方团购券在点击确认预约时才会正式核销。</view>
          <view class="notice-dialog__line">3. 如遇支付失败或订单未刷新，请先返回订单页查看最新状态。</view>
          <button class="notice-dialog__button" @tap="closeNotice">我知道了</button>
        </view>
      </view>
    </template>
  </AppPageShell>
</template>

<style scoped lang="scss">
.important-card,
.groupon-panel,
.action-hint-card,
.pay-helper-row,
.confirm-footer,
.notice-dialog {
  border-radius: 24rpx;
}

.important-card {
  display: flex;
  align-items: center;
  gap: 16rpx;
  margin: 20rpx 0;
  padding: 22rpx 24rpx;
  background: #fff7ea;
}

.important-card__badge {
  width: 48rpx;
  height: 48rpx;
  border-radius: 50%;
  background: #ffb327;
  color: #231815;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 900;
}

.important-card__content {
  flex: 1;
}

.important-card__title,
.groupon-panel__row,
.action-hint-card__title,
.confirm-footer__amount,
.notice-dialog__title {
  color: #231815;
}

.important-card__title,
.action-hint-card__title,
.notice-dialog__title {
  font-size: 28rpx;
  font-weight: 800;
}

.important-card__desc,
.groupon-panel__hint,
.action-hint-card__desc,
.pay-helper-row__text,
.confirm-footer__duration,
.notice-dialog__line {
  color: #8b8079;
  font-size: 24rpx;
  line-height: 1.6;
}

.important-card__action,
.pay-helper-row__action {
  color: #f5661d;
  font-size: 24rpx;
  font-weight: 800;
}

.groupon-panel {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  padding: 24rpx;
  background: #fff6e8;
}

.coupon-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.action-hint-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  padding: 24rpx;
  background: #f9f6f2;
}

.action-hint-card__content {
  flex: 1;
}

.action-hint-card__actions {
  display: flex;
  gap: 12rpx;
}

.action-hint-card__ghost,
.action-hint-card__primary,
.pay-channel,
.footer-button,
.notice-dialog__button {
  min-height: 72rpx;
  padding: 0 24rpx;
  border-radius: 18rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 26rpx;
  font-weight: 800;
}

.action-hint-card__ghost,
.pay-channel,
.button-ghost {
  background: #f2ede7;
  color: #5a514d;
}

.action-hint-card__primary,
.button-primary,
.notice-dialog__button {
  background: #ffb327;
  color: #231815;
}

.pay-channels {
  display: flex;
  gap: 16rpx;
}

.pay-channel--active {
  background: #ffedd0;
  color: #f5661d;
}

.pay-channel--disabled {
  opacity: 0.5;
}

.pay-helper-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  margin-top: 16rpx;
  padding: 20rpx;
  background: #fff7ea;
}

.confirm-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  margin-top: 24rpx;
  padding: 24rpx;
  background: #ffffff;
  box-shadow: 0 8rpx 32rpx rgba(35, 24, 21, 0.08);
}

.confirm-footer__actions {
  display: flex;
  gap: 12rpx;
}

.notice-mask {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32rpx;
}

.notice-dialog {
  width: 100%;
  padding: 32rpx;
  background: #ffffff;
}
</style>
