<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { benefitApi, storeApi } from '@/api';
import {
  AppPageShell,
  BannerSwiper,
  CouponCompactCard,
  PageErrorState,
  QuickActionGrid,
  type QuickActionItem,
} from '@/components';
import { useLocationStore, useStoreContextStore } from '@/stores';
import type { CouponCard, StoreCard as StoreCardModel } from '@/types';
import { toCouponCard, toStoreCard } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { openCouponTab } from '@/utils/couponNavigation';
import { navigateTo, showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';

const locationStore = useLocationStore();
const storeContextStore = useStoreContextStore();

const storeCards = ref<StoreCardModel[]>([]);
const coupons = ref<CouponCard[]>([]);
const error = ref('');

const currentStore = computed(() => storeContextStore.currentStore || storeCards.value[0] || null);
const bannerItems = computed(() => {
  const items = storeCards.value.map((item) => item.cover).filter(Boolean);
  return items.length ? items : [];
});
const heroTitle = computed(() => (currentStore.value ? '随时开局' : '先选门店'));
const heroSubtitle = computed(() => {
  if (currentStore.value) {
    return `${currentStore.value.title} 已为你准备好包间、卡券和预约入口`;
  }
  return '门店、房间、时段、团购预检和我的卡券，都从这里进入';
});

function setDefaultLocation() {
  if (!locationStore.cityName) {
    locationStore.setLocation({
      cityCode: '441900',
      cityName: '东莞',
      latitude: 23.0207,
      longitude: 113.7518,
    });
  }
}

async function loadStores() {
  error.value = '';

  try {
    const response = await storeApi.list({
      latitude: locationStore.latitude ?? undefined,
      longitude: locationStore.longitude ?? undefined,
      page: 1,
      page_size: 4,
    });

    storeCards.value = response.items.map(toStoreCard).slice(0, 4);

    if (storeCards.value[0] && !storeContextStore.currentStoreId) {
      storeContextStore.setCurrentStore(storeCards.value[0]);
    }
  } catch (err) {
    error.value = err instanceof Error ? err.message : '首页门店数据加载失败';
  }
}

async function loadCoupons() {
  try {
    const response = await benefitApi.listCoupons({
      page: 1,
      page_size: 4,
      status: 'ACTIVE',
    });
    coupons.value = response.items.map(toCouponCard).slice(0, 4);
  } catch {
    coupons.value = [];
  }
}

function openStoreList() {
  navigateTo(USER_APP_ROUTES.store);
}

function openCurrentStore() {
  if (!currentStore.value) {
    navigateTo(USER_APP_ROUTES.store);
    return;
  }

  storeContextStore.setCurrentStore(currentStore.value);
  navigateTo(`${USER_APP_ROUTES.storeDetail}?store_id=${encodeURIComponent(currentStore.value.id)}`);
}

function openCouponList(tab: 'wallet' | 'coupon' | 'exchange' = 'coupon') {
  openCouponTab(tab);
}

function openBookingGuide() {
  navigateTo(USER_APP_ROUTES.contentFaq);
}

function openPointsCenter() {
  navigateTo(USER_APP_ROUTES.mePointsFlows);
}

function openWifiGuide() {
  showToast('请先进入门店详情查看 WiFi 信息');
}

function openMemberBag() {
  navigateTo(USER_APP_ROUTES.meMemberCards);
}

function openRunningOrder() {
  navigateTo(USER_APP_ROUTES.order);
}

const featureEntries = computed<QuickActionItem[]>(() => [
  {
    key: 'booking',
    title: '自助订房',
    subtitle: '门店 / 包间 / 时段',
    iconText: '订',
  },
  {
    key: 'exchange',
    title: '团购验券',
    subtitle: '美团 / 抖音 / 大众点评',
    badge: '热门',
    iconText: '券',
  },
]);

const serviceEntries = computed<QuickActionItem[]>(() => [
  {
    key: 'guide',
    title: '预约指南',
    subtitle: '新手必看',
    badge: '必看',
    iconText: '指',
  },
  {
    key: 'points',
    title: '积分中心',
    iconText: '分',
  },
  {
    key: 'wifi',
    title: 'WiFi 连接',
    iconText: '网',
  },
  {
    key: 'bag',
    title: '我的卡包',
    iconText: '包',
  },
]);

function handleFeatureSelect(item: QuickActionItem) {
  if (item.key === 'booking') {
    openCurrentStore();
    return;
  }

  openCouponList('exchange');
}

function handleServiceSelect(item: QuickActionItem) {
  if (item.key === 'guide') {
    openBookingGuide();
    return;
  }
  if (item.key === 'points') {
    openPointsCenter();
    return;
  }
  if (item.key === 'wifi') {
    openWifiGuide();
    return;
  }
  openMemberBag();
}

onMounted(() => {
  setDefaultLocation();
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.home,
    storeId: storeContextStore.currentStoreId,
  });
  void loadStores();
  void loadCoupons();
});
</script>

<template>
  <AppPageShell :title="currentStore?.title || '超级蛋壳'" :subtitle="currentStore?.address || '选择门店后继续预约、核销和查看卡券'" hide-header>
    <view class="home-header">
      <view class="home-header__content" @tap="openStoreList">
        <view class="home-header__store">{{ currentStore?.title || '选择门店' }} ></view>
        <view class="home-header__address">{{ currentStore?.address || '点击切换到门店列表' }}</view>
      </view>
      <view class="home-header__capsule" @tap="openRunningOrder">
        <text>单</text>
        <text class="home-header__capsule-line" />
        <text>我</text>
      </view>
    </view>

    <BannerSwiper
      :title="heroTitle"
      :subtitle="heroSubtitle"
      :items="bannerItems"
      badge="私密沉浸娱乐空间"
      :mascot-text="currentStore?.title?.slice(0, 2) || '蛋壳'"
      @tap="openCurrentStore"
    />

    <view class="page-divider-title">快捷入口</view>
    <QuickActionGrid :items="featureEntries" :columns="2" @select="handleFeatureSelect" />

    <view class="page-panel service-strip">
      <QuickActionGrid :items="serviceEntries" :columns="4" compact @select="handleServiceSelect" />
    </view>

    <view class="coupon-section">
      <view class="page-divider-title">优惠礼券</view>
      <PageErrorState v-if="error" title="门店加载失败" :description="error" />
      <view v-else-if="coupons.length" class="coupon-grid">
        <CouponCompactCard
          v-for="item in coupons"
          :key="item.id"
          :card="item"
          compact
          primary-text="去使用"
          @tap="openCouponList('coupon')"
        />
      </view>
      <view v-else class="page-panel mini-empty-card">
        <view class="mini-empty-card__icon">券</view>
        <view class="mini-empty-card__title">暂无可展示卡券</view>
        <view class="mini-empty-card__desc">当前账号还没有可用卡券，购买、兑换或领取成功后会在这里展示。</view>
      </view>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.home-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16rpx;
  margin-bottom: 24rpx;
}

.home-header__content {
  flex: 1;
  min-width: 0;
}

.home-header__store {
  color: #231815;
  font-size: 36rpx;
  font-weight: 900;
}

.home-header__address {
  margin-top: 8rpx;
  color: #8c8b92;
  font-size: 22rpx;
  line-height: 1.4;
}

.home-header__capsule {
  display: flex;
  align-items: center;
  gap: 16rpx;
  min-width: 172rpx;
  height: 72rpx;
  padding: 0 24rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.96);
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
  box-shadow: 0 10rpx 24rpx rgba(108, 76, 58, 0.08);
}

.home-header__capsule-line {
  width: 2rpx;
  height: 28rpx;
  background: #e9ded6;
}

.service-strip {
  margin-top: 24rpx;
  margin-bottom: 28rpx;
  padding: 18rpx;
}

.coupon-section {
  margin-top: 4rpx;
}

.coupon-grid {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}
</style>
