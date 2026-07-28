<script setup lang="ts">
import { navigateBack } from '@/utils/navigation';

withDefaults(
  defineProps<{
    title: string;
    subtitle?: string;
    showBack?: boolean;
    hideHeader?: boolean;
  }>(),
  {
    subtitle: '',
    showBack: false,
    hideHeader: false,
  },
);
</script>

<template>
  <view class="page-shell">
    <view v-if="!hideHeader" class="shell-header">
      <view class="shell-header__side">
        <view v-if="showBack" class="shell-back" @tap="navigateBack()">
          <view class="shell-back__arrow" />
        </view>
      </view>

      <view class="shell-header__main">
        <view class="shell-header__title">{{ title }}</view>
        <view v-if="subtitle" class="shell-header__subtitle">{{ subtitle }}</view>
      </view>

      <view class="shell-capsule">
        <view class="shell-capsule__dots">
          <text class="shell-capsule__dot" />
          <text class="shell-capsule__dot" />
          <text class="shell-capsule__dot" />
        </view>
        <view class="shell-capsule__divider" />
        <view class="shell-capsule__target">
          <view class="shell-capsule__target-ring" />
        </view>
      </view>
    </view>

    <slot />
  </view>
</template>

<style scoped lang="scss">
.shell-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 18rpx;
  padding: 10rpx 0 26rpx;
}

.shell-header__side {
  display: flex;
  align-items: center;
  width: 88rpx;
  min-height: 88rpx;
}

.shell-back {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 68rpx;
  height: 68rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 10rpx 24rpx rgba(108, 76, 58, 0.08);
}

.shell-back__arrow {
  width: 22rpx;
  height: 22rpx;
  border-left: 4rpx solid #1f1613;
  border-bottom: 4rpx solid #1f1613;
  transform: rotate(45deg);
}

.shell-header__main {
  display: flex;
  flex: 1;
  min-width: 0;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding-top: 8rpx;
}

.shell-header__title {
  color: #1f1613;
  font-size: 42rpx;
  font-weight: 900;
  line-height: 1.2;
}

.shell-header__subtitle {
  margin-top: 10rpx;
  color: #8f8b89;
  font-size: 22rpx;
  line-height: 1.5;
  text-align: center;
}

.shell-capsule {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 176rpx;
  height: 72rpx;
  padding: 0 22rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 10rpx 24rpx rgba(108, 76, 58, 0.08);
}

.shell-capsule__dots {
  display: flex;
  align-items: center;
  gap: 10rpx;
}

.shell-capsule__dot {
  width: 10rpx;
  height: 10rpx;
  border-radius: 50%;
  background: #1f1613;
}

.shell-capsule__divider {
  width: 2rpx;
  height: 30rpx;
  background: #e9e0da;
}

.shell-capsule__target {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36rpx;
  height: 36rpx;
  border: 4rpx solid #1f1613;
  border-radius: 50%;
}

.shell-capsule__target-ring {
  width: 12rpx;
  height: 12rpx;
  border-radius: 50%;
  background: #1f1613;
}
</style>
