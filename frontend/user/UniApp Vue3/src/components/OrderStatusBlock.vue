<script setup lang="ts">
defineProps<{
  title: string;
  statusText: string;
  detail?: string;
}>();
</script>

<template>
  <view class="page-panel status-block">
    <view class="status-block__title">{{ title }}</view>
    <view class="status-block__status">{{ statusText }}</view>
    <view v-if="detail" class="status-block__detail">{{ detail }}</view>
  </view>
</template>

<style scoped lang="scss">
.status-block {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
  padding: 30rpx 32rpx;
}

.status-block__title {
  font-size: 24rpx;
  color: #8a817a;
}

.status-block__status {
  font-size: 40rpx;
  font-weight: 700;
  color: #231815;
}

.status-block__detail {
  font-size: 24rpx;
  line-height: 1.6;
  color: #6a615b;
}
</style>
