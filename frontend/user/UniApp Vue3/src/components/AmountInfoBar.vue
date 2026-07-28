<script setup lang="ts">
defineProps<{
  title: string;
  value: string;
  detail?: string;
}>();
</script>

<template>
  <view class="page-panel amount-bar">
    <view class="amount-bar__meta">
      <view class="amount-bar__title">{{ title }}</view>
      <view v-if="detail" class="amount-bar__detail">{{ detail }}</view>
    </view>
    <view class="amount-bar__value">{{ value }}</view>
  </view>
</template>

<style scoped lang="scss">
.amount-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24rpx;
  padding: 28rpx 32rpx;
  background: linear-gradient(135deg, #fff9f1 0%, #fff1d6 100%);
}

.amount-bar__meta {
  flex: 1;
}

.amount-bar__title {
  font-size: 26rpx;
  font-weight: 600;
  color: #6a615b;
}

.amount-bar__detail {
  margin-top: 10rpx;
  font-size: 22rpx;
  color: #8a807a;
}

.amount-bar__value {
  flex-shrink: 0;
  font-size: 40rpx;
  font-weight: 900;
  color: #ff9800;
}
</style>
