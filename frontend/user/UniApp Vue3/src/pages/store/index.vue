<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { storeApi } from '@/api';
import { AppPageShell, BannerSwiper, PageErrorState, StoreCard } from '@/components';
import { useLocationStore, useStoreContextStore } from '@/stores';
import type { StoreCard as StoreCardModel } from '@/types';
import { toStoreCard } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';

const locationStore = useLocationStore();
const storeContextStore = useStoreContextStore();

const keyword = ref('');
const storeCards = ref<StoreCardModel[]>([]);
const loading = ref(false);
const error = ref('');

const cityName = computed(() => storeContextStore.currentCityName || locationStore.cityName || '选择城市');
const heroStore = computed(() => storeCards.value[0] || null);
const bannerItems = computed(() => storeCards.value.map((item) => item.cover).filter(Boolean));

async function loadStores() {
  loading.value = true;
  error.value = '';

  try {
    const response = await storeApi.list({
      keyword: keyword.value || undefined,
      latitude: locationStore.latitude ?? undefined,
      longitude: locationStore.longitude ?? undefined,
      page: 1,
      page_size: 12,
    });

    storeCards.value = response.items.map(toStoreCard);
  } catch (err) {
    error.value = err instanceof Error ? err.message : '门店列表加载失败';
  } finally {
    loading.value = false;
  }
}

function openDetail(card: StoreCardModel) {
  storeContextStore.setCurrentStore(card);
  navigateTo(`${USER_APP_ROUTES.storeDetail}?store_id=${encodeURIComponent(card.id)}`);
}

function handleConsult() {
  if (heroStore.value) {
    openDetail(heroStore.value);
    return;
  }

  navigateTo(USER_APP_ROUTES.contentFaq);
}

function openCitySelector() {
  showToast('城市切换能力将在后续版本补齐，当前默认使用已定位城市');
}

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.store,
    storeId: storeContextStore.currentStoreId,
  });
  void loadStores();
});
</script>

<template>
  <AppPageShell title="门店选择" subtitle="选择适合你的门店，再继续看房间、时段和卡券。" showBack>
    <view class="page-panel store-search">
      <view class="store-search__city" @tap="openCitySelector">{{ cityName }} ▾</view>
      <input
        v-model="keyword"
        class="store-search__input"
        placeholder="搜索门店"
        confirm-type="search"
        @confirm="loadStores"
      />
    </view>

    <BannerSwiper
      title="自助社交娱乐空间"
      subtitle="找一家合适的门店，继续选择包间、预约时段和团购券使用方式。"
      :items="bannerItems"
      badge="门店推荐"
      :mascot-text="heroStore?.title?.slice(0, 2) || '门店'"
      @tap="handleConsult"
    />

    <PageErrorState v-if="error" title="门店加载失败" :description="error" />

    <view v-else-if="!loading && !storeCards.length" class="page-panel mini-empty-card">
      <view class="mini-empty-card__icon">店</view>
      <view class="mini-empty-card__title">暂无门店</view>
      <view class="mini-empty-card__desc">当前城市暂时没有可展示门店，可以切换城市或稍后再试。</view>
    </view>

    <view v-else class="store-list">
      <StoreCard v-for="card in storeCards" :key="card.id" :card="card" @select="openDetail(card)" />
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.store-search {
  display: flex;
  align-items: center;
  gap: 16rpx;
  margin-bottom: 22rpx;
  padding: 14rpx;
}

.store-search__city {
  min-width: 190rpx;
  min-height: 74rpx;
  padding: 0 24rpx;
  border-radius: 22rpx;
  background: #ffffff;
  color: #314864;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28rpx;
  font-weight: 700;
  box-shadow: 0 10rpx 24rpx rgba(79, 74, 70, 0.06);
}

.store-search__input {
  flex: 1;
  min-width: 0;
  height: 74rpx;
  padding: 0 24rpx;
  border-radius: 22rpx;
  background: #f9f3ec;
  color: #6d625c;
  font-size: 28rpx;
}

.store-list {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
  margin-top: 24rpx;
}
</style>
