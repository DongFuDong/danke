<script setup lang="ts">
defineProps<{
  title: string;
  subtitle: string;
  rows: Array<{ label: string; value: string }>;
}>();
</script>

<template>
  <view class="page-panel booking-summary">
    <view class="booking-summary__title">{{ title }}</view>
    <view class="booking-summary__subtitle">{{ subtitle }}</view>
    <view class="booking-summary__grid">
      <view v-for="row in rows" :key="row.label" class="booking-summary__item">
        <view class="booking-summary__label">{{ row.label }}</view>
        <view class="booking-summary__value">{{ row.value }}</view>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.booking-summary {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
  padding: 28rpx;
}

.booking-summary__title {
  color: #231815;
  font-size: 34rpx;
  font-weight: 900;
}

.booking-summary__subtitle {
  color: #8a807a;
  font-size: 24rpx;
  line-height: 1.5;
}

.booking-summary__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.booking-summary__item {
  padding: 22rpx;
  border-radius: 20rpx;
  background: #fff7ee;
}

.booking-summary__label {
  color: #8a807a;
  font-size: 22rpx;
}

.booking-summary__value {
  margin-top: 10rpx;
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}
</style>
