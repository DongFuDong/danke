<script setup lang="ts">
import { computed } from 'vue';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateBackOrTo, type RouteFallbackMode } from '@/utils/navigation';
import zhuotaiBg from '@/assets/legacy/zhuotai-bg.png';

const props = withDefaults(defineProps<{
  title: string;
  subtitle?: string;
  heroSubtitle?: string;
  showBack?: boolean;
  fallbackRoute?: string;
  fallbackMode?: RouteFallbackMode;
  variant?: 'default' | 'auth';
}>(), {
  showBack: false,
  fallbackRoute: '',
  fallbackMode: 'redirect',
  variant: 'default',
});

const tabRoutes = new Set<string>([
  MERCHANT_APP_ROUTES.home,
  MERCHANT_APP_ROUTES.board,
  MERCHANT_APP_ROUTES.order,
  MERCHANT_APP_ROUTES.me,
]);

const shouldShowBack = computed(() => {
  if (props.variant === 'auth') {
    return false;
  }

  if (props.showBack) {
    return true;
  }

  const route = (globalThis as { getCurrentPages?: () => Array<{ route?: string }> }).getCurrentPages?.() || [];
  const currentPage = route[route.length - 1];
  const currentRoute = currentPage?.route ? `/${currentPage.route}` : '';

  if (!currentRoute) {
    return false;
  }

  return !tabRoutes.has(currentRoute);
});

function handleBack() {
  if (props.fallbackRoute) {
    navigateBackOrTo(props.fallbackRoute, props.fallbackMode);
    return;
  }

  navigateBackOrTo(MERCHANT_APP_ROUTES.home, 'switchTab');
}
</script>

<template>
  <view class="page-shell" :class="`page-shell--${variant}`">
    <view class="shell-hero" :class="`shell-hero--${variant}`">
      <image v-if="variant !== 'auth'" class="shell-hero__legacy-bg" :src="zhuotaiBg" mode="aspectFill" />
      <view v-if="shouldShowBack" class="shell-hero__back" @tap="handleBack">
        <view class="shell-hero__back-line shell-hero__back-line--first"></view>
        <view class="shell-hero__back-line shell-hero__back-line--second"></view>
      </view>
      <view class="shell-hero__title">{{ title }}</view>
      <view v-if="heroSubtitle || subtitle" class="shell-hero__subtitle">{{ heroSubtitle || subtitle }}</view>
      <view class="shell-hero__capsule">
        <view class="shell-hero__dot"></view>
        <view class="shell-hero__dot"></view>
        <view class="shell-hero__dot"></view>
        <view class="shell-hero__divider"></view>
        <view class="shell-hero__dash"></view>
        <view class="shell-hero__divider"></view>
        <view class="shell-hero__ring"></view>
      </view>
      <view v-if="variant === 'auth'" class="shell-brand">
        <view class="shell-brand__mascot">
          <view class="shell-brand__ear shell-brand__ear--left"></view>
          <view class="shell-brand__ear shell-brand__ear--right"></view>
          <view class="shell-brand__cap"></view>
          <view class="shell-brand__face">
            <view class="shell-brand__eyes">
              <view class="shell-brand__eye"></view>
              <view class="shell-brand__eye"></view>
            </view>
            <view class="shell-brand__mouth"></view>
          </view>
        </view>
        <view class="shell-brand__label">超级蛋壳</view>
      </view>
    </view>
    <view class="shell-panel" :class="`shell-panel--${variant}`">
      <slot />
    </view>
  </view>
</template>

<style scoped lang="scss">
.shell-hero {
  position: relative;
  min-height: 206rpx;
  padding: 52rpx 0 8rpx;
  overflow: hidden;
}

.shell-hero--auth {
  min-height: 452rpx;
  padding-top: 56rpx;
}

.shell-hero__legacy-bg {
  position: absolute;
  right: -48rpx;
  bottom: -48rpx;
  width: 420rpx;
  height: 300rpx;
  opacity: 0.42;
  pointer-events: none;
}

.shell-hero__back {
  position: absolute;
  left: 2rpx;
  top: 72rpx;
  width: 52rpx;
  height: 52rpx;
  opacity: 0.9;
}

.shell-hero__back-line {
  position: absolute;
  left: 10rpx;
  width: 30rpx;
  height: 4rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.92);
  transform-origin: left center;
}

.shell-hero__back-line--first {
  top: 16rpx;
  transform: rotate(-45deg);
}

.shell-hero__back-line--second {
  top: 36rpx;
  transform: rotate(45deg);
}

.shell-hero__title {
  position: relative;
  z-index: 1;
  text-align: center;
  font-size: 54rpx;
  font-weight: 700;
  color: #ffffff;
  letter-spacing: 0;
}

.shell-hero__subtitle {
  position: relative;
  z-index: 1;
  margin-top: 10rpx;
  text-align: center;
  font-size: 22rpx;
  color: rgba(255, 255, 255, 0.78);
}

.shell-hero__capsule {
  position: absolute;
  right: 0;
  top: 54rpx;
  width: 224rpx;
  height: 80rpx;
  padding: 0 24rpx;
  border-radius: 999rpx;
  background: rgba(168, 131, 129, 0.38);
  box-shadow: var(--merchant-shadow-soft);
  display: flex;
  align-items: center;
  gap: 10rpx;
  backdrop-filter: blur(8rpx);
}

.shell-hero__dot {
  width: 12rpx;
  height: 12rpx;
  border-radius: 50%;
  background: #ffffff;
}

.shell-hero__divider {
  width: 1rpx;
  height: 32rpx;
  background: rgba(255, 255, 255, 0.24);
}

.shell-hero__dash {
  width: 26rpx;
  height: 6rpx;
  border-radius: 999rpx;
  background: #ffffff;
  margin-left: auto;
}

.shell-hero__ring {
  width: 30rpx;
  height: 30rpx;
  border-radius: 50%;
  border: 6rpx solid #ffffff;
}

.shell-brand {
  margin-top: 92rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 18rpx;
}

.shell-brand__mascot {
  position: relative;
  width: 148rpx;
  height: 132rpx;
}

.shell-brand__ear {
  position: absolute;
  top: 12rpx;
  width: 38rpx;
  height: 44rpx;
  border-radius: 22rpx 22rpx 16rpx 16rpx;
  background: #ffd9ad;
  border: 4rpx solid #9c6438;
}

.shell-brand__ear--left {
  left: 10rpx;
  transform: rotate(-20deg);
}

.shell-brand__ear--right {
  right: 10rpx;
  transform: rotate(20deg);
}

.shell-brand__cap {
  position: absolute;
  left: 40rpx;
  top: 0;
  width: 68rpx;
  height: 42rpx;
  border-radius: 40rpx 40rpx 18rpx 18rpx;
  background: #ef5a2f;
  border: 4rpx solid #9a321a;
  z-index: 3;
}

.shell-brand__face {
  position: absolute;
  left: 18rpx;
  right: 18rpx;
  top: 26rpx;
  bottom: 0;
  border-radius: 54rpx 54rpx 48rpx 48rpx;
  background: #fffdfc;
  border: 4rpx solid #d7b499;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12rpx;
}

.shell-brand__eyes {
  display: flex;
  gap: 18rpx;
}

.shell-brand__eye {
  width: 16rpx;
  height: 22rpx;
  border-radius: 50%;
  background: #2f2f2f;
}

.shell-brand__mouth {
  width: 24rpx;
  height: 12rpx;
  border-bottom: 4rpx solid #f1a65a;
  border-radius: 0 0 20rpx 20rpx;
}

.shell-brand__label {
  min-width: 176rpx;
  min-height: 60rpx;
  padding: 0 24rpx;
  border-radius: 999rpx;
  background: #ffffff;
  color: #ff6f0d;
  font-size: 28rpx;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow: var(--merchant-shadow-soft);
}

.shell-panel {
  display: flex;
  flex-direction: column;
  gap: 22rpx;
  min-height: calc(100vh - 220rpx);
}

.shell-panel--auth {
  margin-top: -8rpx;
}
</style>
