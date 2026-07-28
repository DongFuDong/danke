<script setup lang="ts">
import type { CouponCard } from '@/types';

defineProps<{
  card: CouponCard;
  highlight?: string;
  primaryText?: string;
  compact?: boolean;
}>();

const emit = defineEmits<{
  (event: 'tap'): void;
}>();
</script>

<template>
  <view class="coupon-compact" :class="{ 'coupon-compact--compact': compact }" @tap="emit('tap')">
    <view class="coupon-compact__main">
      <view class="coupon-compact__head">
        <view class="coupon-compact__title">{{ card.title }}</view>
        <view class="coupon-compact__tag">{{ card.statusText }}</view>
      </view>
      <view class="coupon-compact__store">{{ card.storeName || '平台通用' }}</view>
      <view class="coupon-compact__meta">{{ card.freeTimeText }} · {{ card.expireText }}</view>
    </view>

    <view class="coupon-compact__side">
      <view class="coupon-compact__highlight">{{ highlight || card.freeTimeText }}</view>
      <view class="coupon-compact__cta">{{ primaryText || '去使用' }}</view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.coupon-compact {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 168rpx;
  gap: 20rpx;
  overflow: hidden;
  border-radius: 22rpx;
  background: linear-gradient(90deg, #ef6236 0%, #ff9847 58%, #ffc45a 100%);
  color: #ffffff;
}

.coupon-compact--compact {
  grid-template-columns: minmax(0, 1fr) 148rpx;
}

.coupon-compact__main {
  min-width: 0;
  padding: 24rpx 22rpx;
}

.coupon-compact__head {
  display: flex;
  align-items: flex-start;
  gap: 12rpx;
}

.coupon-compact__title {
  flex: 1;
  min-width: 0;
  font-size: 28rpx;
  font-weight: 900;
  line-height: 1.4;
}

.coupon-compact__tag {
  flex-shrink: 0;
  min-height: 36rpx;
  padding: 0 12rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.22);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20rpx;
  font-weight: 700;
}

.coupon-compact__store,
.coupon-compact__meta {
  margin-top: 10rpx;
  color: rgba(255, 255, 255, 0.9);
  font-size: 22rpx;
  line-height: 1.5;
}

.coupon-compact__side {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 14rpx;
  padding: 24rpx 18rpx;
  background: rgba(255, 255, 255, 0.12);
}

.coupon-compact__highlight {
  font-size: 28rpx;
  font-weight: 900;
  text-align: center;
}

.coupon-compact__cta {
  min-width: 104rpx;
  min-height: 48rpx;
  padding: 0 14rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.92);
  color: #ef6236;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 22rpx;
  font-weight: 800;
}
</style>
