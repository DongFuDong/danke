<script setup lang="ts">
import { computed } from 'vue';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { redirectTo } from '@/utils/navigation';

type StoreModuleTabItem = {
  label: string;
  route: string;
  hint: string;
};

const props = defineProps<{
  activeRoute?: string;
}>();

const tabItems: StoreModuleTabItem[] = [
  {
    label: '门店总览',
    route: MERCHANT_APP_ROUTES.storeIndex,
    hint: '查看当前门店配置总览',
  },
  {
    label: '门店资料',
    route: MERCHANT_APP_ROUTES.storeProfile,
    hint: '维护基础资料与展示媒体',
  },
  {
    label: '营业状态',
    route: MERCHANT_APP_ROUTES.storeBusiness,
    hint: '设置营业状态与营业时段',
  },
  {
    label: '房间列表',
    route: MERCHANT_APP_ROUTES.storeRooms,
    hint: '查看房型分布与房态入口',
  },
  {
    label: '价格规则',
    route: MERCHANT_APP_ROUTES.storePricing,
    hint: '查看套餐价与分时规则',
  },
];

function detectCurrentRoute(): string {
  const pages = (globalThis as { getCurrentPages?: () => Array<{ route?: string }> }).getCurrentPages?.() || [];
  const currentPage = pages[pages.length - 1];
  return currentPage?.route ? `/${currentPage.route}` : MERCHANT_APP_ROUTES.storeIndex;
}

const currentRoute = computed(() => props.activeRoute || detectCurrentRoute());
const activeItem = computed(
  () => tabItems.find((item) => item.route === currentRoute.value) || tabItems[0],
);

function handleSelect(item: StoreModuleTabItem): void {
  if (item.route === currentRoute.value) {
    return;
  }

  redirectTo(item.route);
}
</script>

<template>
  <view class="store-tabs page-panel">
    <view class="store-tabs__head">
      <view class="store-tabs__copy">
        <text class="store-tabs__title">门店子页导航</text>
        <text class="store-tabs__desc">{{ activeItem.hint }}</text>
      </view>
      <text class="store-tabs__badge">{{ activeItem.label }}</text>
    </view>

    <view class="store-tabs__scroll">
      <view class="store-tabs__list">
        <button
          v-for="item in tabItems"
          :key="item.route"
          class="store-tabs__item"
          :class="{ 'store-tabs__item--active': item.route === currentRoute }"
          @tap="handleSelect(item)"
          @click="handleSelect(item)"
        >
          <text class="store-tabs__item-label">{{ item.label }}</text>
          <text class="store-tabs__item-hint">{{ item.hint }}</text>
        </button>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.store-tabs {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
  padding: 22rpx 24rpx;
}

.store-tabs__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16rpx;
}

.store-tabs__copy {
  min-width: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6rpx;
}

.store-tabs__title {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.store-tabs__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.store-tabs__badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 52rpx;
  padding: 0 18rpx;
  border-radius: 999rpx;
  background: rgba(255, 245, 236, 0.98);
  color: var(--merchant-primary);
  font-size: 22rpx;
  font-weight: 700;
  flex-shrink: 0;
}

.store-tabs__scroll {
  width: 100%;
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
}

.store-tabs__list {
  display: flex;
  gap: 14rpx;
  min-width: max-content;
  padding-right: 8rpx;
}

.store-tabs__item {
  min-width: 210rpx;
  min-height: 112rpx;
  padding: 18rpx 18rpx 16rpx;
  border-radius: 24rpx;
  border: 1rpx solid rgba(255, 163, 88, 0.14);
  background: linear-gradient(180deg, rgba(255, 250, 245, 0.98) 0%, #ffffff 100%);
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10rpx;
  text-align: left;
  color: var(--merchant-text-strong);
  box-shadow: var(--merchant-shadow-soft);
}

.store-tabs__item--active {
  border-color: rgba(255, 138, 25, 0.28);
  background: linear-gradient(180deg, rgba(255, 243, 225, 0.98) 0%, rgba(255, 250, 244, 0.98) 100%);
}

.store-tabs__item-label {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.store-tabs__item-hint {
  font-size: 20rpx;
  line-height: 1.45;
  color: var(--merchant-muted);
}
</style>
