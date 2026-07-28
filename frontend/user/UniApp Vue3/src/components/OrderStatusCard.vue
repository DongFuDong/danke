<script setup lang="ts">
defineProps<{
  title: string;
  status: string;
  subtitle: string;
  amount?: string;
}>();

const emit = defineEmits<{
  (event: 'tap'): void;
}>();
</script>

<template>
  <view class="page-panel order-status-card" @tap="emit('tap')">
    <view class="order-status-card__top">
      <view>
        <view class="order-status-card__title">{{ title }}</view>
        <view class="order-status-card__subtitle">{{ subtitle }}</view>
      </view>
      <view class="order-status-card__tag">{{ status }}</view>
    </view>
    <view v-if="amount" class="order-status-card__amount">{{ amount }}</view>
  </view>
</template>

<style scoped lang="scss">
.order-status-card {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
  padding: 26rpx 24rpx;
}

.order-status-card__top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16rpx;
}

.order-status-card__title {
  color: #231815;
  font-size: 30rpx;
  font-weight: 900;
}

.order-status-card__subtitle {
  margin-top: 10rpx;
  color: #8a807a;
  font-size: 24rpx;
  line-height: 1.5;
}

.order-status-card__tag {
  flex-shrink: 0;
  min-height: 44rpx;
  padding: 0 16rpx;
  border-radius: 999rpx;
  background: #fff2dd;
  color: #ff9800;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 22rpx;
  font-weight: 800;
}

.order-status-card__amount {
  color: #231815;
  font-size: 34rpx;
  font-weight: 900;
}
</style>
