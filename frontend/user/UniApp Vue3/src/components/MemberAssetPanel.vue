<script setup lang="ts">
defineProps<{
  title: string;
  value: string;
  subtitle?: string;
  accent?: string;
}>();

const emit = defineEmits<{
  (event: 'tap'): void;
}>();
</script>

<template>
  <view class="asset-panel" @tap="emit('tap')">
    <view class="asset-panel__title">{{ title }}</view>
    <view class="asset-panel__value" :style="{ color: accent || '#231815' }">{{ value }}</view>
    <view v-if="subtitle" class="asset-panel__subtitle">{{ subtitle }}</view>
  </view>
</template>

<style scoped lang="scss">
.asset-panel {
  min-height: 150rpx;
  padding: 24rpx 22rpx;
  border-radius: 24rpx;
  background: #ffffff;
  border: 1rpx solid #f2e6d9;
}

.asset-panel__title {
  color: #8a807a;
  font-size: 24rpx;
}

.asset-panel__value {
  margin-top: 12rpx;
  font-size: 40rpx;
  font-weight: 900;
  line-height: 1.2;
}

.asset-panel__subtitle {
  margin-top: 10rpx;
  color: #9a8f87;
  font-size: 22rpx;
  line-height: 1.5;
}
</style>
