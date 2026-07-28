<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onLoad, onShow } from '@dcloudio/uni-app';
import { benefitApi, type ThirdPartyCouponVerifyResult } from '@/api';
import { AppPageShell, CouponCompactCard } from '@/components';
import { toCouponCard, toThirdPartyCouponContext, type CouponCard } from '@/types';
import { useBookingDraftStore } from '@/stores';
import { COUPON_TAB_STORAGE_KEY } from '@/utils/couponNavigation';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { readStorage, removeStorage, writeStorage } from '@/utils/storage';
import { trackEvent } from '@/utils/telemetry';

type CouponTab = 'wallet' | 'coupon' | 'exchange';
type GrouponChannel = 'meituan' | 'douyin' | 'dazhong';

const bookingDraftStore = useBookingDraftStore();
const tab = ref<CouponTab>('coupon');
const items = ref<CouponCard[]>([]);
const exchangeCode = ref('');
const selectedChannel = ref<GrouponChannel>('meituan');
const exchangeLoading = ref(false);
const exchangeResult = ref<ThirdPartyCouponVerifyResult | null>(null);
const exchangeError = ref('');

const exchangeContext = computed(() => {
  if (!exchangeResult.value) {
    return null;
  }

  return toThirdPartyCouponContext({
    voucher_code: exchangeResult.value.voucherCode,
    channel_type: exchangeResult.value.channelType,
    verify_id: exchangeResult.value.verifyId,
    title: exchangeResult.value.title,
    amount: exchangeResult.value.amount,
    support_reservation: exchangeResult.value.support_reservation,
    applicable_store_ids: exchangeResult.value.applicable_store_ids,
    applicable_room_type_ids: exchangeResult.value.applicable_room_type_ids,
    applicable_business_types: exchangeResult.value.applicable_business_types,
    applicable_date_ranges: exchangeResult.value.applicable_date_ranges,
    applicable_time_ranges: exchangeResult.value.applicable_time_ranges,
    precheck_snapshot: exchangeResult.value.precheck_snapshot,
    precheck_status: exchangeResult.value.precheck_status,
    precheck_message: exchangeResult.value.precheck_message,
    message: exchangeResult.value.message,
  });
});

const listTitle = computed(() => {
  if (tab.value === 'wallet') return '储值卡 / 余额权益';
  if (tab.value === 'exchange') return '团购兑换';
  return '优惠券';
});

const channelOptions: Array<{ value: GrouponChannel; label: string }> = [
  { value: 'meituan', label: '美团' },
  { value: 'douyin', label: '抖音' },
  { value: 'dazhong', label: '大众点评' },
];

async function loadCoupons() {
  try {
    const params = { page: 1, page_size: 20, status: 'ACTIVE' };
    const response = tab.value === 'wallet'
      ? await benefitApi.listMemberCards(params)
      : await benefitApi.listCoupons(params);
    items.value = response.items.map(toCouponCard);
  } catch {
    items.value = [];
  }
}

function normalizeTab(value: unknown): CouponTab {
  return value === 'wallet' || value === 'coupon' || value === 'exchange' ? value : 'coupon';
}

async function setTab(nextTab: CouponTab) {
  tab.value = nextTab;
  writeStorage(COUPON_TAB_STORAGE_KEY, nextTab);
  await loadCoupons();
}

function restoreTabFromStorage() {
  const storedTab = normalizeTab(readStorage<string>(COUPON_TAB_STORAGE_KEY, 'coupon'));
  tab.value = storedTab;
  removeStorage(COUPON_TAB_STORAGE_KEY);
}

function openExchangeGuide() {
  navigateTo(USER_APP_ROUTES.contentFaq);
}

function openRechargeCenter() {
  navigateTo(USER_APP_ROUTES.meRecharge);
}

async function submitPrecheck() {
  const voucherCode = exchangeCode.value.trim();
  if (!voucherCode) {
    showToast('请输入团购券码');
    return;
  }

  exchangeLoading.value = true;
  exchangeError.value = '';
  exchangeResult.value = null;

  try {
    const result = await benefitApi.precheckThirdPartyCoupon({
      voucher_code: voucherCode,
      channel_type: selectedChannel.value,
      request_no: `precheck-${Date.now()}`,
    });

    if (!result.successful) {
      throw new Error(result.precheck_message || result.message || '团购券预检失败');
    }

    exchangeResult.value = result;
    if (exchangeContext.value) {
      bookingDraftStore.setThirdPartyCouponContext(exchangeContext.value);
    }

    trackEvent('third_party_coupon_precheck_success', {
      pageRoute: USER_APP_ROUTES.meCoupons,
      channelType: selectedChannel.value,
      voucherCode,
    });
  } catch (error) {
    exchangeError.value = error instanceof Error ? error.message : '团购券预检失败';
    bookingDraftStore.setThirdPartyCouponContext(null);
    trackEvent('third_party_coupon_precheck_failed', {
      pageRoute: USER_APP_ROUTES.meCoupons,
      channelType: selectedChannel.value,
      voucherCode,
      message: exchangeError.value,
    });
  } finally {
    exchangeLoading.value = false;
  }
}

function goToBookingWithCoupon() {
  if (!exchangeContext.value) {
    showToast('请先完成团购券预检');
    return;
  }

  navigateTo(USER_APP_ROUTES.home);
}

onLoad((query) => {
  tab.value = normalizeTab(query?.tab);
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.meCoupons,
    tab: tab.value,
  });
  void loadCoupons();
});

onShow(() => {
  restoreTabFromStorage();
  void loadCoupons();
});
</script>

<template>
  <AppPageShell title="卡券中心" subtitle="查看储值卡、优惠券和第三方团购兑换入口。">
    <view class="coupon-head">
      <view class="coupon-tabs">
        <view class="coupon-tabs__item" :class="{ 'coupon-tabs__item--active': tab === 'wallet' }" @tap="setTab('wallet')">储值卡</view>
        <view class="coupon-tabs__item" :class="{ 'coupon-tabs__item--active': tab === 'coupon' }" @tap="setTab('coupon')">优惠券</view>
        <view class="coupon-tabs__item" :class="{ 'coupon-tabs__item--active': tab === 'exchange' }" @tap="setTab('exchange')">兑换</view>
      </view>
    </view>

    <view v-if="tab === 'wallet'" class="page-panel recharge-entry" @tap="openRechargeCenter">
      <view>
        <view class="recharge-entry__title">储值卡充值</view>
        <view class="recharge-entry__desc">支持充 100 送 10 一类方案，充值后余额可用于订单抵扣。</view>
      </view>
      <view class="recharge-entry__button">去充值</view>
    </view>

    <template v-if="tab !== 'exchange'">
      <view v-if="items.length" class="coupon-sale-list">
        <CouponCompactCard
          v-for="item in items"
          :key="item.id"
          :card="item"
          :highlight="tab === 'wallet' ? item.statusText : item.freeTimeText"
          :primary-text="tab === 'wallet' ? '去使用' : '下单时选用'"
        />
      </view>

      <view v-else class="page-panel coupon-empty">
        <view class="coupon-empty__title">{{ listTitle }}暂无数据</view>
        <view class="coupon-empty__desc">
          {{ tab === 'wallet' ? '当前账号还没有储值权益记录，充值成功后会在这里展示。' : '当前账号下还没有可展示的优惠券记录。' }}
        </view>
      </view>
    </template>

    <template v-else>
      <view class="page-panel exchange-panel">
        <view class="exchange-title">第三方团购券预检</view>
        <view class="exchange-desc">先校验券码，再进入选房和选时段流程，最终在结算页完成核销。</view>

        <view class="channel-list">
          <view
            v-for="channel in channelOptions"
            :key="channel.value"
            class="channel-chip"
            :class="{ 'channel-chip--active': selectedChannel === channel.value }"
            @tap="selectedChannel = channel.value"
          >
            {{ channel.label }}
          </view>
        </view>

        <input
          v-model="exchangeCode"
          class="exchange-input"
          placeholder="请输入团购券码"
          confirm-type="done"
        />
        <view class="exchange-button" :class="{ 'exchange-button--disabled': exchangeLoading }" @tap="submitPrecheck">
          {{ exchangeLoading ? '预检中...' : '去预检' }}
        </view>

        <view v-if="exchangeError" class="exchange-error">{{ exchangeError }}</view>

        <view v-if="exchangeContext" class="exchange-result">
          <view class="exchange-result__title">{{ exchangeContext.title }}</view>
          <view class="exchange-result__row">平台：{{ selectedChannel === 'meituan' ? '美团' : selectedChannel === 'douyin' ? '抖音' : '大众点评' }}</view>
          <view class="exchange-result__row">券码：{{ exchangeContext.voucherCode }}</view>
          <view class="exchange-result__row">预计金额：{{ exchangeContext.amountText }}</view>
          <view class="exchange-result__row">适用门店：{{ exchangeContext.applicableStoreIds.length ? exchangeContext.applicableStoreIds.join('、') : '以后端校验为准' }}</view>
          <view class="exchange-result__row">适用时段：{{ exchangeContext.applicableTimeRanges.length ? '已返回限制时段' : '全天可用' }}</view>
          <view class="exchange-result__message">{{ exchangeContext.precheckMessage }}</view>
          <view class="exchange-result__cta" @tap="goToBookingWithCoupon">去预约使用</view>
        </view>
      </view>

      <view class="exchange-guide-title">兑换使用说明</view>
      <view class="exchange-guide">
        <view>1. 先完成第三方团购券预检。</view>
        <view>2. 再进入门店和房间选择，只展示当前券可用的预约项。</view>
        <view>3. 最终在结算页点击确认预约时，才会进行正式核销。</view>
      </view>
      <view class="exchange-step-card" @tap="openExchangeGuide">查看帮助</view>
    </template>
  </AppPageShell>
</template>

<style scoped lang="scss">
.coupon-tabs {
  display: flex;
  gap: 36rpx;
  margin-bottom: 28rpx;
}

.coupon-tabs__item {
  position: relative;
  padding-bottom: 14rpx;
  color: #2a1d19;
  font-size: 30rpx;
  font-weight: 900;
}

.coupon-tabs__item--active::after {
  content: '';
  position: absolute;
  left: 50%;
  bottom: 0;
  width: 46rpx;
  height: 8rpx;
  margin-left: -23rpx;
  border-radius: 999rpx;
  background: #ffb327;
}

.coupon-sale-list {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.recharge-entry {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18rpx;
  margin-bottom: 22rpx;
  padding: 26rpx 24rpx;
}

.recharge-entry__title {
  color: #231815;
  font-size: 30rpx;
  font-weight: 900;
}

.recharge-entry__desc {
  margin-top: 8rpx;
  color: #8a807a;
  font-size: 24rpx;
  line-height: 1.5;
}

.recharge-entry__button {
  flex-shrink: 0;
  min-width: 128rpx;
  min-height: 58rpx;
  border-radius: 999rpx;
  background: #fff2dd;
  color: #ff9800;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24rpx;
  font-weight: 800;
}

.coupon-empty {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
  padding: 28rpx;
}

.coupon-empty__title {
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}

.coupon-empty__desc {
  color: #8a807a;
  font-size: 24rpx;
  line-height: 1.6;
}

.exchange-panel {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
  padding: 28rpx;
}

.exchange-title {
  color: #231815;
  font-size: 32rpx;
  font-weight: 900;
}

.exchange-desc {
  color: #8a807a;
  font-size: 24rpx;
  line-height: 1.6;
}

.channel-list {
  display: flex;
  gap: 16rpx;
  flex-wrap: wrap;
}

.channel-chip {
  min-width: 120rpx;
  padding: 16rpx 24rpx;
  border-radius: 999rpx;
  background: #f4f1ee;
  color: #6d625c;
  font-size: 24rpx;
  font-weight: 700;
  text-align: center;
}

.channel-chip--active {
  background: #ffedd0;
  color: #f5661d;
}

.exchange-input {
  width: 100%;
  min-height: 88rpx;
  padding: 0 24rpx;
  border-radius: 20rpx;
  background: #f7f5f2;
  color: #231815;
  font-size: 28rpx;
  box-sizing: border-box;
}

.exchange-button,
.exchange-result__cta,
.exchange-step-card {
  min-height: 84rpx;
  border-radius: 20rpx;
  background: #ffb327;
  color: #231815;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28rpx;
  font-weight: 900;
}

.exchange-button--disabled {
  opacity: 0.6;
}

.exchange-error {
  color: #d93025;
  font-size: 24rpx;
  line-height: 1.5;
}

.exchange-result {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
  padding: 24rpx;
  border-radius: 20rpx;
  background: #fff6e8;
}

.exchange-result__title {
  color: #231815;
  font-size: 28rpx;
  font-weight: 900;
}

.exchange-result__row,
.exchange-result__message,
.exchange-guide {
  color: #6d625c;
  font-size: 24rpx;
  line-height: 1.6;
}

.exchange-guide-title {
  margin: 28rpx 0 18rpx;
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}
</style>
