<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { benefitApi } from '@/api';
import { AppPageShell, CouponCompactCard } from '@/components';
import { toCouponCard, type CouponCard } from '@/types';
import { openCouponTab } from '@/utils/couponNavigation';
import { showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';

type MemberBagTab = 'coupon' | 'wallet' | 'discount';

const tab = ref<MemberBagTab>('coupon');
const memberCards = ref<CouponCard[]>([]);
const discountCoupons = ref<CouponCard[]>([]);

const currentItems = computed(() => {
  if (tab.value === 'discount') {
    return discountCoupons.value;
  }

  return memberCards.value;
});

async function loadMemberAssets() {
  try {
    const [cardsResponse, couponsResponse] = await Promise.all([
      benefitApi.listMemberCards({
        page: 1,
        page_size: 20,
      }),
      benefitApi.listCoupons({
        page: 1,
        page_size: 20,
      }),
    ]);

    memberCards.value = cardsResponse.items.map(toCouponCard);
    discountCoupons.value = couponsResponse.items.map(toCouponCard);
  } catch {
    memberCards.value = [];
    discountCoupons.value = [];
  }
}

function normalizeTab(value: unknown): MemberBagTab {
  if (value === 'coupon' || value === 'wallet' || value === 'discount') {
    return value;
  }

  return 'coupon';
}

function openExchangeEntry() {
  openCouponTab('exchange');
}

function openCouponMall() {
  openCouponTab('coupon');
}

function usePlaceholder(item: CouponCard) {
  showToast(`权益《${item.title}》请在预约确认页或下单页按规则选择使用`);
}

onLoad((query) => {
  tab.value = normalizeTab(query?.tab);
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: '/pages/me/member-cards',
    tab: tab.value,
  });
  void loadMemberAssets();
});
</script>

<template>
  <AppPageShell title="我的卡包" subtitle="会员卡、储值卡和优惠券统一收纳。">
    <view class="bag-tabs">
      <view class="bag-tabs__item" :class="{ 'bag-tabs__item--active': tab === 'coupon' }" @tap="tab = 'coupon'">会员卡</view>
      <view class="bag-tabs__item" :class="{ 'bag-tabs__item--active': tab === 'wallet' }" @tap="tab = 'wallet'">储值卡</view>
      <view class="bag-tabs__item" :class="{ 'bag-tabs__item--active': tab === 'discount' }" @tap="tab = 'discount'">优惠券</view>
    </view>

    <view v-if="!currentItems.length" class="page-panel bag-empty">
      <view class="bag-empty__icon">券</view>
      <view class="bag-empty__title">当前分类暂无可用权益</view>
      <view class="bag-empty__desc">当前账号下没有这类可用资产，后续领取、购买或兑换成功后会显示在这里。</view>
      <view class="bag-empty__actions">
        <button class="bag-empty__ghost" @tap="openExchangeEntry">团购兑换</button>
        <button class="bag-empty__primary" @tap="openCouponMall">查看卡券</button>
      </view>
    </view>

    <view v-else class="bag-list">
      <CouponCompactCard
        v-for="item in currentItems"
        :key="item.id"
        :card="item"
        :highlight="tab === 'wallet' ? item.statusText : item.freeTimeText"
        :primary-text="tab === 'wallet' ? '说明' : '去使用'"
        @tap="usePlaceholder(item)"
      />

      <view class="bag-bottom-actions">
        <button class="bag-bottom-actions__exchange" @tap="openExchangeEntry">团购兑换</button>
        <button class="bag-bottom-actions__buy" @tap="openCouponMall">查看卡券</button>
      </view>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.bag-tabs {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin-bottom: 30rpx;
}

.bag-tabs__item {
  position: relative;
  padding: 10rpx 0 18rpx;
  text-align: center;
  color: #6f7075;
  font-size: 32rpx;
  font-weight: 800;
}

.bag-tabs__item--active {
  color: #ffb327;
}

.bag-tabs__item--active::after {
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

.bag-empty {
  display: flex;
  min-height: 760rpx;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 20rpx;
  padding: 50rpx 34rpx;
  text-align: center;
}

.bag-empty__icon {
  font-size: 96rpx;
  font-weight: 900;
}

.bag-empty__title {
  color: #1c1c1e;
  font-size: 38rpx;
  font-weight: 800;
}

.bag-empty__desc {
  color: #9c9da3;
  font-size: 28rpx;
  line-height: 1.7;
}

.bag-empty__actions,
.bag-bottom-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 22rpx;
  width: 100%;
  margin-top: 30rpx;
}

.bag-empty__ghost,
.bag-empty__primary,
.bag-bottom-actions__exchange,
.bag-bottom-actions__buy {
  min-height: 88rpx;
  border: none;
  border-radius: 16rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28rpx;
  font-weight: 800;
}

.bag-empty__ghost,
.bag-bottom-actions__exchange {
  background: #ffffff;
  color: #ff9800;
  border: 2rpx solid #ff9800;
}

.bag-empty__primary,
.bag-bottom-actions__buy {
  background: linear-gradient(135deg, #ffb327 0%, #ff9800 100%);
  color: #ffffff;
}

.bag-list {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}
</style>
