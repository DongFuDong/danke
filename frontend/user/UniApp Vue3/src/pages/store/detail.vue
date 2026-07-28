<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { bookingApi, priceApi, storeApi, type BookingRoomCard, type Store } from '@/api';
import { AppPageShell, PageErrorState, RoomCard, StoreHeroCard } from '@/components';
import { useBookingDraftStore, useStoreContextStore } from '@/stores';
import type { RoomCard as RoomCardModel, StoreCard as StoreCardModel } from '@/types';
import { toRoomCard, toStoreCard } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { readH5QueryValue } from '@/utils/h5Query';
import { readQueryValue } from '@/utils/query';
import { trackEvent } from '@/utils/telemetry';

const storeContextStore = useStoreContextStore();
const bookingDraftStore = useBookingDraftStore();

const storeId = ref('');
const storeDetail = ref<Store | null>(null);
const storeCard = ref<StoreCardModel | null>(null);
const roomCards = ref<Array<{ raw: BookingRoomCard; card: RoomCardModel }>>([]);
const error = ref('');
const selectedTab = ref('全部');
const packageSummary = ref('加载中...');
const onlyAvailable = ref(false);

const thirdPartyCoupon = computed(() => bookingDraftStore.draft?.thirdPartyCouponContext || null);
const selectedTag = computed(() => {
  if (!thirdPartyCoupon.value) return '';
  const channelMap: Record<string, string> = {
    meituan: '美团团购券',
    douyin: '抖音团购券',
    dazhong: '大众点评团购券',
  };
  return `当前使用 ${channelMap[String(thirdPartyCoupon.value.channelType).toLowerCase()] || '第三方团购券'}`;
});
const pageTitle = computed(() => storeCard.value?.title || storeContextStore.currentStoreName || '门店详情');
const heroCard = computed(() => storeCard.value);
const categoryTabs = computed(() => {
  const categories = Array.from(new Set(roomCards.value.map((item) => item.card.subtitle).filter(Boolean)));
  return ['全部', ...categories];
});
const filteredRooms = computed(() => {
  const categoryFiltered = selectedTab.value === '全部'
    ? roomCards.value
    : roomCards.value.filter((item) => item.card.subtitle === selectedTab.value);

  const availableFiltered = onlyAvailable.value
    ? categoryFiltered.filter((item) => String(item.card.status || '').toUpperCase() === 'IDLE')
    : categoryFiltered;

  if (!thirdPartyCoupon.value?.applicableRoomTypeIds.length) {
    return availableFiltered;
  }

  return availableFiltered.filter((item) => {
    const roomTypeId = String((item.raw as Record<string, unknown>).room_type_id || (item.raw as Record<string, unknown>).roomTypeId || '');
    return roomTypeId === '' || thirdPartyCoupon.value?.applicableRoomTypeIds.includes(roomTypeId);
  });
});
const availableRoomCount = computed(() => {
  return roomCards.value.filter((item) => String(item.card.status || '').toUpperCase() === 'IDLE').length;
});
const roomCountText = computed(() => `当前共 ${roomCards.value.length} 间房，空闲 ${availableRoomCount.value} 间`);

async function loadData() {
  if (!storeId.value) {
    error.value = '缺少门店编号';
    return;
  }

  error.value = '';

  try {
    const [detail, rooms, plans] = await Promise.all([
      storeApi.detail(storeId.value),
      bookingApi.getBookableRooms(storeId.value),
      priceApi.listPackagePlans(storeId.value).catch(() => ({ items: [] })),
    ]);

    storeDetail.value = detail;
    storeCard.value = toStoreCard(detail);
    storeContextStore.setCurrentStore(storeCard.value);
    roomCards.value = rooms.items.map((item) => ({
      raw: item,
      card: toRoomCard(item),
    }));
    packageSummary.value = plans.items.length
      ? `${plans.items.length} 个套餐可选，也支持自选时长预约`
      : '价格、时段和房态均以后端实时返回为准';
  } catch (err) {
    error.value = err instanceof Error ? err.message : '门店详情加载失败';
  }
}

function openBooking(roomId: string) {
  navigateTo(`${USER_APP_ROUTES.booking}?store_id=${encodeURIComponent(storeId.value)}&room_id=${encodeURIComponent(roomId)}`);
}

function showRouteHint() {
  if (!storeDetail.value?.address) {
    showToast('当前门店地址还未补充完整');
    return;
  }

  showToast(`请根据门店地址到店：${storeDetail.value.address}`);
}

function openWifiHint() {
  const wifiName = storeCard.value?.wifiName || 'Super Eggshell Wi-Fi';
  const wifiPassword = storeCard.value?.wifiPassword || '请到店后查看';
  showToast(`WiFi：${wifiName}，密码：${wifiPassword}`);
}

function toggleAvailableRooms() {
  onlyAvailable.value = !onlyAvailable.value;
}

onLoad((query) => {
  storeId.value = readQueryValue(query, 'store_id') || storeContextStore.currentStoreId;
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.storeDetail,
    storeId: storeId.value,
    hasThirdPartyCoupon: Boolean(thirdPartyCoupon.value),
  });
  void loadData();
});

onMounted(() => {
  if (!storeId.value) {
    storeId.value = readH5QueryValue('store_id') || storeContextStore.currentStoreId;
  }
  if (storeId.value && !storeDetail.value) {
    void loadData();
  }
});
</script>

<template>
  <AppPageShell :title="pageTitle" showBack>
    <StoreHeroCard
      v-if="heroCard"
      :card="heroCard"
      :selected-tag="selectedTag"
      @route="showRouteHint"
      @wifi="openWifiHint"
    />

    <view class="page-panel detail-note">
      <view class="detail-note__title">预约说明</view>
      <view class="detail-note__desc">{{ packageSummary }}</view>
      <view class="detail-note__meta">{{ roomCountText }}</view>
      <view class="detail-note__switch" @tap="toggleAvailableRooms">
        <text>{{ onlyAvailable ? '只看空闲房间' : '显示全部房间' }}</text>
        <view class="detail-note__toggle" :class="{ 'detail-note__toggle--active': onlyAvailable }">
          <view class="detail-note__thumb" />
        </view>
      </view>
    </view>

    <view class="page-panel detail-filter">
      <view class="page-divider-title">房型筛选</view>
      <view class="detail-filter__tabs">
        <view
          v-for="tabItem in categoryTabs"
          :key="tabItem"
          class="detail-filter__tab"
          :class="{ 'detail-filter__tab--active': selectedTab === tabItem }"
          @tap="selectedTab = tabItem"
        >
          {{ tabItem }}
        </view>
      </view>
    </view>

    <PageErrorState v-if="error" title="门店详情加载失败" :description="error" />

    <view v-else-if="!filteredRooms.length" class="page-panel mini-empty-card">
      <view class="mini-empty-card__icon">房</view>
      <view class="mini-empty-card__title">当前暂无可预约房间</view>
      <view class="mini-empty-card__desc">
        可以切换房型、关闭“只看空闲房间”，或稍后再试。
      </view>
    </view>

    <view v-else class="room-grid">
      <RoomCard v-for="item in filteredRooms" :key="item.card.id" :card="item.card" @select="openBooking(item.card.id)" />
    </view>

    <view v-if="heroCard" class="page-panel bottom-intent">
      <view>
        <view class="bottom-intent__title">选好房间后进入预约页</view>
        <view class="bottom-intent__desc">先选日期和时段，再到结算页统一核算价格、卡券和余额。</view>
      </view>
      <view class="bottom-intent__button" @tap="filteredRooms[0] && openBooking(filteredRooms[0].card.id)">去预约</view>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.detail-note,
.detail-filter,
.bottom-intent {
  margin-bottom: 18rpx;
  padding: 24rpx;
}

.detail-note__title,
.bottom-intent__title {
  color: #231815;
  font-size: 30rpx;
  font-weight: 800;
}

.detail-note__desc,
.detail-note__meta,
.bottom-intent__desc {
  margin-top: 10rpx;
  color: #8b8079;
  font-size: 24rpx;
  line-height: 1.6;
}

.detail-note__switch {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14rpx;
  margin-top: 18rpx;
  color: #b38b59;
  font-size: 24rpx;
}

.detail-note__toggle {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  width: 90rpx;
  height: 48rpx;
  padding: 4rpx;
  border-radius: 999rpx;
  background: #ece7e2;
}

.detail-note__toggle--active {
  justify-content: flex-end;
  background: #ffd188;
}

.detail-note__thumb {
  width: 40rpx;
  height: 40rpx;
  border-radius: 50%;
  background: #ffffff;
}

.detail-filter__tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}

.detail-filter__tab {
  min-height: 62rpx;
  padding: 0 24rpx;
  border-radius: 999rpx;
  background: #f6f1eb;
  color: #7c6f67;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 24rpx;
  font-weight: 700;
}

.detail-filter__tab--active {
  background: #fff2dd;
  color: #ff9800;
}

.room-grid {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.bottom-intent {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18rpx;
}

.bottom-intent__button {
  min-width: 152rpx;
  min-height: 74rpx;
  padding: 0 24rpx;
  border-radius: 999rpx;
  background: linear-gradient(135deg, #ffb327 0%, #ff9800 100%);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24rpx;
  font-weight: 800;
}
</style>
